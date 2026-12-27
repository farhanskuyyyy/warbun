<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductOptions
{
    public function activeGroups(Product $product): array
    {
        return array_values(array_filter($product->option_groups ?? [], fn (array $group) => $group['active']));
    }

    public function revision(array $groups): string
    {
        return hash('sha256', json_encode($groups, JSON_THROW_ON_ERROR));
    }

    public function variantIds(array $groups): array
    {
        return collect($groups)->flatMap(fn (array $group) => collect($group['choices'])->pluck('variant_product_id'))
            ->filter()->unique()->values()->all();
    }

    public function editorItems(): array
    {
        return Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku'])
            ->map(fn (Product $item) => ['id' => $item->id, 'label' => $item->name.' · '.$item->sku])->all();
    }

    public function prepare(string $json, ?Product $product = null): ?array
    {
        $input = json_decode($json, true);
        $groups = Validator::validate(['option_groups' => $input], [
            'option_groups' => 'present|array|list|max:12',
            'option_groups.*' => 'required|array:id,name,active,variant,min,max,choices',
            'option_groups.*.id' => 'nullable|uuid|distinct',
            'option_groups.*.name' => 'required|string|max:100',
            'option_groups.*.active' => 'required|boolean',
            'option_groups.*.variant' => 'required|boolean',
            'option_groups.*.min' => 'required|integer|min:0|max:24',
            'option_groups.*.max' => 'required|integer|min:1|max:24',
            'option_groups.*.choices' => 'required|array|list|min:1|max:24',
            'option_groups.*.choices.*' => 'required|array:id,name,active,default,delta,variant_product_id',
            'option_groups.*.choices.*.id' => 'nullable|uuid|distinct',
            'option_groups.*.choices.*.name' => 'required|string|max:100',
            'option_groups.*.choices.*.active' => 'required|boolean',
            'option_groups.*.choices.*.default' => 'required|boolean',
            'option_groups.*.choices.*.delta' => 'required|decimal:0,2|min:0|max:999999999999.99',
            'option_groups.*.choices.*.variant_product_id' => 'nullable|integer|min:1',
        ])['option_groups'];
        $previous = collect($product?->option_groups ?? [])->keyBy('id');
        $variants = Product::whereIn('id', $this->variantIds($groups))->pluck('id')->all();
        $variantGroups = 0;

        foreach ($groups as &$group) {
            $old = $previous->get($group['id'] ?? '');
            if (($group['id'] ?? null) && ! $old) {
                $this->invalid('The product options have changed. Reload the product.');
            }
            $group['id'] ??= (string) Str::uuid();
            $group['name'] = trim($group['name']);
            $group['min'] = (int) $group['min'];
            $group['max'] = (int) $group['max'];
            $group['active'] = (bool) $group['active'];
            $group['variant'] = (bool) $group['variant'];
            $oldChoices = collect($old['choices'] ?? [])->keyBy('id');
            $active = 0;
            $defaults = 0;
            $usedVariants = [];

            foreach ($group['choices'] as &$choice) {
                $oldChoice = $oldChoices->get($choice['id'] ?? '');
                if (($choice['id'] ?? null) && ! $oldChoice) {
                    $this->invalid('The product options have changed. Reload the product.');
                }
                $choice['id'] ??= (string) Str::uuid();
                $choice['name'] = trim($choice['name']);
                if ($choice['name'] === '' || $group['name'] === '') {
                    $this->invalid('Enter a name for each option group and choice.');
                }
                $choice['delta'] = Money::decimal(Money::cents($choice['delta']));
                $choice['active'] = (bool) $choice['active'];
                $choice['default'] = (bool) $choice['default'];
                $choice['variant_product_id'] = isset($choice['variant_product_id']) ? (int) $choice['variant_product_id'] : null;
                $sku = $choice['variant_product_id'];
                if ($group['variant']) {
                    if (! $sku || $sku === $product?->id || isset($usedVariants[$sku]) ||
                        ($choice['active'] && ! in_array($sku, $variants, true)) || $choice['delta'] !== '0.00') {
                        $this->invalid('Each variant choice must use a different SKU and its listed price.');
                    }
                    $usedVariants[$sku] = true;
                } elseif ($sku !== null) {
                    $this->invalid('Only variant choices may reference a SKU.');
                }
                if ($choice['default'] && (! $choice['active'] || $choice['delta'] !== '0.00' || $group['variant'])) {
                    $this->invalid('Defaults must be active, free options.');
                }
                $active += (int) $choice['active'];
                $defaults += (int) $choice['default'];
            }
            unset($choice);

            if ($group['min'] > $group['max'] || ($group['active'] && $group['max'] > $active) || $defaults > $group['max']) {
                $this->invalid('Check the minimum, maximum and active choices for each group.');
            }
            if ($group['variant'] && ($group['min'] !== 1 || $group['max'] !== 1 || ($group['active'] && ++$variantGroups > 1))) {
                $this->invalid('A product may have one active variant group with exactly one required choice.');
            }
        }
        unset($group);

        return $groups ?: null;
    }

    public function storefrontGroups(Product $product): array
    {
        $groups = $this->activeGroups($product);
        $variants = Product::with('unit')->whereIn('id', $this->variantIds($groups))->get()->keyBy('id');

        foreach ($groups as &$group) {
            $group['choices'] = array_values(array_filter($group['choices'], fn (array $choice) => $choice['active']));
            foreach ($group['choices'] as &$choice) {
                if ($group['variant']) {
                    $sku = $variants->get($choice['variant_product_id']);
                    $choice['available'] = $sku && $sku->is_active && $sku->current_stock > 0;
                    $choice['stock'] = $sku?->is_active ? $sku->current_stock : 0;
                    $choice['priceMinor'] = $sku ? Money::cents($sku->selling_price) : 0;
                    $choice['unit'] = $sku?->unit?->symbol;
                    $choice['sku'] = $sku?->sku;
                } else {
                    $choice['priceMinor'] = Money::cents($choice['delta']);
                }
            }
            unset($choice);
        }
        unset($group);

        return $groups;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['option_groups' => __($message)]);
    }
}
