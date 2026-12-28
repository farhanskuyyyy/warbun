<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class CustomerOrderPricing
{
    public function __construct(private ProductOptions $options) {}

    public static function rules(): array
    {
        return [
            'items' => 'required|array|list|min:1|max:100',
            'items.*.product_id' => 'required|integer|min:1',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
            'items.*.choices' => 'sometimes|array|list|max:288',
            'items.*.choices.*' => 'required|uuid',
            'items.*.note' => 'nullable|string|max:300',
        ];
    }

    public function price(array $items, bool $lock = false): array
    {
        $ids = array_column($items, 'product_id');
        $parents = Product::whereIn('id', $ids)->get(['id', 'option_groups']);
        foreach ($parents as $parent) {
            $ids = array_merge($ids, $this->options->variantIds($this->options->activeGroups($parent)));
        }
        $query = Product::with('unit')->whereIn('id', array_unique($ids))->orderBy('id');
        $products = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');
        $subtotal = 0;
        $orders = [];
        $cart = [];
        $errors = [];
        $stock = [];
        $keys = [];

        foreach ($items as $item) {
            $id = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];
            $choices = $item['choices'] ?? [];
            sort($choices, SORT_STRING);
            $note = trim($item['note'] ?? '');
            $key = json_encode([$id, $choices, $note], JSON_THROW_ON_ERROR);
            if (isset($keys[$key])) {
                $this->invalid('Combine identical items before ordering.');
            }
            $keys[$key] = true;
            $product = $products->get($id);
            $entry = ['id' => $id, 'available' => false, 'image' => null];

            if (! $product || ! $product->is_active || ! $product->is_available_online) {
                $errors[] = __('A product is no longer available. Remove it to continue.');
                $cart[] = $entry;

                continue;
            }

            $entry['image'] = $product->imageUrl();
            try {
                $groups = $this->options->activeGroups($product);
                $resolved = $this->resolve($product, $groups, $choices, $products, $note);
                $sku = $resolved['sku'];
                $price = $resolved['price'];
                $line = Money::multiply($price, $quantity);
            } catch (ValidationException $error) {
                $errors[] = collect($error->errors())->flatten()->first();
                $cart[] = $entry;

                continue;
            }

            $subtotal += $line;
            $stock[$sku->id] = ($stock[$sku->id] ?? 0) + $quantity;
            $orders[] = [
                'product_id' => $sku->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => Money::decimal($price),
                'subtotal' => Money::decimal($line),
            ] + ($resolved['snapshot'] ? ['configuration' => $resolved['snapshot']] : []);
            $cart[] = [
                'id' => $id,
                'sku_id' => $sku->id,
                'available' => true,
                'name' => $product->name,
                'image' => $entry['image'],
                'price' => Money::decimal($price),
                'stock' => $sku->current_stock,
                'unit' => $sku->unit?->symbol,
                'configuration' => $resolved['snapshot'],
            ];
        }

        foreach ($stock as $id => $quantity) {
            $sku = $products->get($id);
            if ($quantity > $sku->current_stock) {
                $errors[] = __('Not enough stock for :name. Available: :count.', ['name' => $sku->name, 'count' => $sku->current_stock]);
            }
        }

        Money::decimal($subtotal);

        return compact('subtotal', 'orders', 'cart', 'errors', 'stock');
    }

    private function resolve(Product $product, array $groups, array $choices, $products, string $note): array
    {
        $sku = $product;
        $selected = [];
        $delta = 0;
        foreach ($groups as $group) {
            $count = 0;
            foreach ($group['choices'] as $choice) {
                if (! $choice['active'] || ! in_array($choice['id'], $choices, true)) {
                    continue;
                }
                $count++;
                $extra = Money::cents($choice['delta']);
                $delta += $extra;
                if ($group['variant']) {
                    $sku = $products->get($choice['variant_product_id']);
                    if (! $sku || ! $sku->is_active) {
                        $this->invalid('A selected variant is no longer available. Edit the item to continue.');
                    }
                }
                $selected[] = [
                    'id' => $choice['id'],
                    'group_id' => $group['id'],
                    'group' => $group['name'],
                    'name' => $choice['name'],
                    'delta' => $choice['delta'],
                ];
            }
            if ($count < $group['min'] || $count > $group['max']) {
                $this->invalid('Review the choices for :product · :group.', [
                    'product' => $product->name, 'group' => $group['name'],
                ]);
            }
        }
        if (count($choices) !== count($selected)) {
            $this->invalid('A selected option is no longer available. Edit the item to continue.');
        }

        $base = Money::cents($sku->selling_price);
        $snapshot = $groups || $note !== '' ? [
            'catalog_product_id' => $product->id,
            'sku' => $sku->sku,
            'variant_name' => $sku->id !== $product->id ? $sku->name : null,
            'base_price' => Money::decimal($base),
            'choices' => $selected,
            'note' => $note,
            'revision' => $this->options->revision($groups),
        ] : null;

        return ['sku' => $sku, 'price' => $base + $delta, 'snapshot' => $snapshot];
    }

    private function invalid(string $message, array $replacements = []): never
    {
        throw ValidationException::withMessages(['items' => __($message, $replacements)]);
    }
}
