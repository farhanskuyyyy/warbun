<?php

namespace App\Services;

use App\Jobs\SendTelegramOrderAlert;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\OperationalNotification;
use App\Support\DeliveryPoint;
use App\Support\Money;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    public function checkout(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            User::lockForUpdate()->findOrFail(auth()->id());
            $customer = Customer::where('user_id', auth()->id())->where('is_active', true)->lockForUpdate()->firstOrFail();
            $old = Order::where('request_key', $data['request_key'])->first();
            if ($old) {
                abort_unless($old->customer_id === $customer->id, 403);

                return $old;
            }
            if ($data['delivery_type'] === 'delivery' && ! empty($data['address_id'])) {
                $data = array_merge($data, app(AddressBookService::class)->shipping($customer, $data['address_id']));
            }
            if (($data['payment_method'] ?? '') === 'online' && config('payments.gateway') !== 'signed-webhook') {
                $this->invalid('Online gateway is not configured.');
            }
            $priced = app(CustomerOrderPricing::class)->price($data['items'], lock: true);
            if ($priced['errors']) {
                throw ValidationException::withMessages(['items' => $priced['errors']]);
            }
            $subtotal = $priced['subtotal'];
            $policy = app(CheckoutPolicy::class);
            $charges = $policy->calculate($subtotal, $data);
            $shipping = $charges['shipping'];
            if (collect($priced['orders'])->contains(fn ($item) => ! empty($item['configuration'])) && empty($data['quote_token'])) {
                $this->invalid('Review the current options and total before placing your order.');
            }
            if (! empty($data['quote_token'])) {
                try {
                    $quote = json_decode(Crypt::decryptString($data['quote_token']), true, 512, JSON_THROW_ON_ERROR);
                } catch (Throwable $exception) {
                    $this->invalid('Your quote has expired. Review the total and try again.');
                }
                if (($quote['user_id'] ?? null) !== auth()->id() || ($quote['expires'] ?? 0) < now()->timestamp || ! hash_equals($quote['fingerprint'] ?? '', $policy->fingerprint($priced['orders'], $charges, $data))) {
                    $this->invalid('Prices or delivery details changed. Review the total and try again.');
                }
            }
            $data = array_merge($data, DeliveryPoint::snapshot($data, $data['delivery_type'] === 'delivery'));
            $order = Order::create(['shipping_latitude' => $data['shipping_latitude'], 'shipping_longitude' => $data['shipping_longitude'], 'order_number' => 'ORD-'.Str::uuid(), 'request_key' => $data['request_key'], 'customer_id' => $customer->id, 'subtotal' => Money::decimal($subtotal), 'shipping_cost' => Money::decimal($shipping), 'discount' => Money::decimal($charges['discount']), 'service_fee' => Money::decimal($charges['fee']), 'checkout_snapshot' => $charges, 'total' => Money::decimal($charges['total']), 'fulfillment_type' => $data['delivery_type'], 'shipping_address' => $data['address'] ?? null, 'notes' => $data['notes'] ?? null, 'status' => 'pending', 'payment_status' => 'pending']);
            foreach ($priced['orders'] as $item) {
                $order->items()->create($item);
            }
            $stock = $priced['stock'];
            ksort($stock);
            foreach ($stock as $sku => $quantity) {
                app(StockService::class)->change($sku, -$quantity, 'Online order reservation', 'order', $order->id);
            }
            Payment::create(['payment_number' => 'PAY-'.Str::uuid(), 'payable_type' => Order::class, 'payable_id' => $order->id, 'customer_id' => $customer->id, 'amount' => $order->total, 'method' => $data['payment_method'] ?? 'transfer', 'status' => 'pending', 'user_id' => auth()->id(), 'expires_at' => now()->addDay()]);
            AuditLog::log('order.created', $order, null, $order->toArray());
            auth()->user()->notify(new OperationalNotification('order.created', $order->id));
            if (app(TelegramOrderAlerts::class)->configured()) {
                DB::afterCommit(function () use ($order): void {
                    try {
                        Bus::dispatch(new SendTelegramOrderAlert($order->id));
                    } catch (Throwable) {
                        Log::warning('Unable to dispatch Telegram order alert.', ['order_id' => $order->id]);
                    }
                });
            }

            return $order;
        }, 3);
    }

    public function transition(Order $order, string $status, ?User $actor = null): Order
    {
        $actor ??= auth()->user();

        return DB::transaction(function () use ($order, $status, $actor) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $permission = match ($status) {
                'confirmed' => 'orders.confirm','completed' => 'orders.complete','cancelled' => 'orders.cancel',default => 'orders.update'
            };
            abort_unless($actor?->is_active && $actor->can($permission), 403);
            $next = ['pending' => ['confirmed', 'cancelled'], 'confirmed' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled']];
            if (! in_array($status, $next[$order->status] ?? [])) {
                $this->invalid('Invalid order transition.');
            }
            if ($status === 'completed' && $order->payment_status !== 'paid') {
                $this->invalid('Order must be paid before completion.');
            }
            if ($status === 'cancelled') {
                if ($order->payments()->whereIn('status', ['paid', 'refunded'])->exists() || in_array($order->payment_status, ['paid', 'partial'])) {
                    $this->invalid('Paid order requires a refund.');
                }
                foreach ($order->items()->orderBy('product_id')->get() as $item) {
                    app(StockService::class)->change($item->product_id, $item->quantity, 'Order cancelled', 'order_cancel', $order->id);
                }
                $order->payments()->where('status', 'pending')->update(['status' => 'cancelled']);
            }
            $old = $order->status;
            $order->update(['status' => $status]);
            AuditLog::log('order.status_updated', $order, ['status' => $old], ['status' => $status], actorId: $actor->id);

            return $order;
        }, 3);
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['status' => __($message)]);
    }
}
