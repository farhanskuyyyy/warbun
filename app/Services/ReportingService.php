<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Models\Sale;
use App\Support\Money;

class ReportingService
{
    public function sales($from, $to, string $channel = 'all'): array
    {
        $sales = collect();
        if ($channel !== 'online') {
            $sales = $sales->concat(Sale::whereBetween('created_at', [$from, $to])->whereIn('status', ['completed', 'refunded'])->get());
        }
        if ($channel !== 'pos') {
            $sales = $sales->concat(Order::whereBetween('created_at', [$from, $to])->whereIn('status', ['confirmed', 'preparing', 'ready', 'completed', 'refunded'])->get());
        }
        $types = match ($channel) {
            'online' => [Order::class],
            'pos' => [Sale::class],
            default => [Sale::class, Order::class],
        };
        $refunds = Refund::whereIn('refundable_type', $types)->whereBetween('created_at', [$from, $to])->get();
        $gross = $sales->sum(fn ($s) => Money::cents($s->subtotal));
        $discounts = $sales->sum(fn ($s) => Money::cents($s->discount));
        $returned = $refunds->sum(fn ($r) => Money::cents($r->amount));
        $net = $sales->sum(fn ($s) => Money::cents($s->total)) - $returned;
        $dates = $sales->map(fn ($s) => $s->created_at->toDateString())->merge($refunds->map(fn ($r) => $r->created_at->toDateString()))->unique()->sort();
        $daily = $dates->map(function ($date) use ($sales, $refunds) {
            $rows = $sales->filter(fn ($s) => $s->created_at->toDateString() === $date);
            $credits = $refunds->filter(fn ($r) => $r->created_at->toDateString() === $date)->sum(fn ($r) => Money::cents($r->amount));

            return (object) ['date' => $date, 'total' => Money::decimal($rows->sum(fn ($s) => Money::cents($s->total)) - $credits), 'count' => $rows->count()];
        });

        return ['grossSales' => Money::decimal($gross), 'totalDiscounts' => Money::decimal($discounts), 'refundTotal' => Money::decimal($returned), 'totalSales' => Money::decimal($net), 'totalTransactions' => $sales->count(), 'avgTransaction' => Money::decimal($sales->count() ? intdiv($net, $sales->count()) : 0), 'dailySales' => $daily];
    }

    public function optionSales($from, $to, array $filters): array
    {
        if (($filters['channel'] ?? '') === 'pos') {
            return [];
        }

        $orders = Order::query()
            ->whereHas('items', fn ($q) => $q->whereNotNull('configuration'))
            ->where(fn ($q) => $q->whereBetween('created_at', [$from, $to])
                ->orWhereHas('refunds', fn ($refunds) => $refunds->whereBetween('created_at', [$from, $to])))
            ->whereIn('status', ['confirmed', 'preparing', 'ready', 'completed', 'refunded'])
            ->with(['items' => fn ($q) => $q->whereNotNull('configuration'), 'refunds.items']);
        $rows = [];
        foreach ($orders->lazyById() as $order) {
            $sold = $order->created_at->betweenIncluded($from, $to);
            foreach ($order->items as $item) {
                $config = $item->configuration;
                if (! $this->matches($item->product_name, $filters['product'] ?? '')
                    || ! $this->matches($config['sku'], $filters['sku'] ?? '')) {
                    continue;
                }
                $line = Money::cents($item->subtotal);
                $lineDiscount = Money::proportion(Money::cents($order->discount), $line, max(1, Money::cents($order->subtotal)));
                [$previous, $returned] = $this->optionReturns($order, $item, $from, $to);
                $portion = 0;
                foreach ($config['choices'] as $choice) {
                    $gross = Money::multiply(Money::cents($choice['delta']), $item->quantity);
                    $before = Money::proportion($lineDiscount, $portion, max(1, $line));
                    $portion += $gross;
                    $discount = Money::proportion($lineDiscount, $portion, max(1, $line)) - $before;
                    if ((! $sold && ! $returned)
                        || ! $this->matches($choice['group'].' '.$choice['name'], $filters['option'] ?? '')) {
                        continue;
                    }
                    $key = json_encode([$config['catalog_product_id'], $item->product_name, $config['sku'], $choice['id'], $choice['group'], $choice['name']], JSON_THROW_ON_ERROR);
                    $rows[$key] ??= [
                        'product' => $item->product_name, 'sku' => $config['sku'], 'group' => $choice['group'], 'choice' => $choice['name'],
                        'units' => 0, 'gross' => 0, 'discount' => 0, 'returned' => 0, 'refund' => 0, 'net' => 0,
                    ];
                    $net = $gross - $discount;
                    $refund = Money::proportion($net, $previous + $returned, $item->quantity)
                        - Money::proportion($net, $previous, $item->quantity);
                    $rows[$key]['units'] += $sold ? $item->quantity : 0;
                    $rows[$key]['gross'] += $sold ? $gross : 0;
                    $rows[$key]['discount'] += $sold ? $discount : 0;
                    $rows[$key]['returned'] += $returned;
                    $rows[$key]['refund'] += $refund;
                    $rows[$key]['net'] += ($sold ? $net : 0) - $refund;
                }
            }
        }

        return collect($rows)->sortBy(['product', 'sku', 'group', 'choice'])->values()->all();
    }

    private function optionReturns(Order $order, OrderItem $item, $from, $to): array
    {
        $previous = 0;
        $returned = 0;
        foreach ($order->refunds as $refund) {
            $quantity = $refund->items->where('order_item_id', $item->id)->sum('quantity');
            if ($refund->created_at->lt($from)) {
                $previous += $quantity;
            } elseif ($refund->created_at->lte($to)) {
                $returned += $quantity;
            }
        }

        return [$previous, $returned];
    }

    private function matches(string $value, string $filter): bool
    {
        return $filter === '' || mb_stripos($value, $filter) !== false;
    }
}
