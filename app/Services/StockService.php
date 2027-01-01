<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function receive(array $data): StockReceipt
    {
        $items = collect($data['items'])->map(fn (array $item) => [
            'product_id' => (int) $item['product_id'],
            'quantity' => (int) $item['quantity'],
            'unit_cost' => isset($item['unit_cost']) ? Money::decimal(Money::cents($item['unit_cost'])) : null,
        ])->sortBy('product_id');
        $supplierId = isset($data['supplier_id']) ? (int) $data['supplier_id'] : null;
        $reference = $data['supplier_reference'] ?? null;
        $notes = $data['notes'] ?? null;
        $hash = hash('sha256', json_encode([$supplierId, $reference, $notes, $items->values()->all()], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($data, $items, $supplierId, $reference, $notes, $hash) {
            $userId = auth()->id();
            User::lockForUpdate()->findOrFail($userId);
            $receipt = StockReceipt::where('user_id', $userId)->where('request_key', $data['request_key'])->first();
            if ($receipt) {
                if ($receipt->payload_hash !== $hash) {
                    throw ValidationException::withMessages(['request_key' => __('This receipt is already recorded. Open it before starting another receipt.')]);
                }

                return $receipt;
            }

            $supplier = $supplierId ? Supplier::where('is_active', true)->find($supplierId) : null;
            if ($supplierId && ! $supplier) {
                throw ValidationException::withMessages(['supplier_id' => __('Choose an active supplier or leave the supplier blank.')]);
            }

            $receipt = StockReceipt::create([
                'user_id' => $userId, 'request_key' => $data['request_key'], 'payload_hash' => $hash,
                'supplier_id' => $supplierId, 'supplier_name' => $supplier?->name,
                'supplier_reference' => $reference, 'notes' => $notes,
            ]);
            foreach ($items as $index => $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);
                if (! $product?->is_active) {
                    throw ValidationException::withMessages(["items.$index.product_id" => __('A product is no longer available for receiving.')]);
                }
                if ($product->current_stock + $item['quantity'] > 2147483647) {
                    throw ValidationException::withMessages(["items.$index.quantity" => __('Quantity would exceed the stock limit for :product.', ['product' => $product->name])]);
                }
                $this->change($product->id, $item['quantity'], __('Stock received'), 'receipt', $receipt->id, $item['unit_cost'], $notes);
            }

            AuditLog::log('stock.received', $receipt, null, $receipt->toArray());

            return $receipt;
        }, 3);
    }

    public function change(int $id, int $quantity, string $reason, string $source = 'manual', ?int $sourceId = null, ?string $cost = null, ?string $notes = null): InventoryTransaction
    {
        return DB::transaction(function () use ($id, $quantity, $reason, $source, $sourceId, $cost, $notes) {
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($id);
            if (trim($reason) === '' || $product->current_stock + $quantity < 0) {
                throw ValidationException::withMessages(['quantity' => __('Insufficient stock or missing reason.')]);
            }
            $before = $product->current_stock;
            $product->update(['current_stock' => $before + $quantity]);
            $movement = InventoryTransaction::create([
                'reference_number' => 'INV-'.Str::uuid(), 'product_id' => $id,
                'type' => $source === 'manual_adjustment' || $source === 'opname' ? 'adjustment' : ($quantity >= 0 ? 'stock_in' : 'stock_out'),
                'source_type' => $source, 'source_id' => $sourceId, 'quantity' => $quantity,
                'previous_stock' => $before, 'new_stock' => $before + $quantity,
                'unit_cost' => $cost, 'notes' => $notes, 'reason' => $reason, 'user_id' => auth()->id(),
            ]);
            AuditLog::log('stock.changed', $movement, ['stock' => $before], ['stock' => $before + $quantity]);

            return $movement;
        });
    }
}
