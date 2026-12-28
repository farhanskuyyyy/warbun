@extends('layouts.app')

@section('title', __('Product Details'))
@section('header', $product->name)

@section('content')
<div class="max-w-2xl space-y-4">
    <div class="bg-white rounded-xl p-6 border border-gray-100">
        <div class="flex items-start justify-between mb-4">
            <div>
                <h2 class="text-xl font-bold">{{ $product->name }}</h2>
                <p class="text-gray-500">SKU: {{ $product->sku }}</p>
                <p class="text-gray-500">{{ __('Barcode') }}: {{ $product->barcode ?? __('Not set') }}</p>
            </div>
            <div class="flex gap-2">
                <x-crud-action action="edit" :href="route('products.edit', $product)" />
                <a href="{{ route('products.index') }}" class="px-3 py-1 bg-gray-100 text-gray-700 rounded text-sm">{{ __('Back') }}</a>
            </div>
        </div>

        @if($product->image)
            <img class="mb-5 h-40 w-40 rounded-lg border border-[var(--line)] bg-white object-contain"
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" alt="{{ $product->name }}">
        @endif

        <div class="grid grid-cols-2 gap-4">
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Category') }}</p>
                <p class="font-medium">{{ $product->category->name }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Type') }}</p>
                <p class="font-medium">{{ $product->productType->name }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Brand') }}</p>
                <p class="font-medium">{{ $product->brand?->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Unit') }}</p>
                <p class="font-medium">{{ $product->unit->name }} ({{ $product->unit->symbol }})</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Cost Price') }}</p>
                <p class="font-medium">{{ \App\Support\Money::format($product->cost_price) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Selling Price') }}</p>
                <p class="font-medium text-primary">{{ \App\Support\Money::format($product->selling_price) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Current Stock') }}</p>
                <p class="font-medium {{ $product->isOutOfStock() ? 'text-red-600' : ($product->isLowStock() ? 'text-orange-500' : '') }}">
                    {{ $product->current_stock }} {{ $product->unit->symbol }}
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">{{ __('Minimum Stock') }}</p>
                <p class="font-medium">{{ $product->minimum_stock }} {{ $product->unit->symbol }}</p>
            </div>
        </div>

        @if($product->description)
            <div class="mt-4 pt-4 border-t border-gray-200">
                <p class="text-xs text-gray-500 uppercase mb-1">{{ __('Description') }}</p>
                <p class="text-gray-700">{{ $product->description }}</p>
            </div>
        @endif

        <div class="mt-4 pt-4 border-t border-gray-200 flex gap-4">
            <span class="px-3 py-1 text-xs rounded-full {{ $product->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                {{ $product->is_active ? 'Active' : 'Inactive' }}
            </span>
            @if($product->is_available_online)
                <span class="px-3 py-1 text-xs rounded-full bg-blue-100 text-blue-700">{{ __('Online') }}</span>
            @endif
            @if($product->is_featured)
                <span class="px-3 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700">{{ __('Featured') }}</span>
            @endif
        </div>
    </div>
    <section class="panel mt-6 p-5 space-y-3" aria-labelledby="product-options-heading">
        <h2 id="product-options-heading" class="text-xl font-bold">{{ __('Product options') }}</h2>
        @forelse($product->option_groups ?? [] as $group)
            <details class="option-editor-group">
                <summary class="font-semibold">
                    {{ $group['name'] }} · {{ $group['active'] ? __('Active') : __('Inactive') }}
                    · {{ $group['variant'] ? __('Inventory variant') : __('Choices: :min–:max', ['min' => $group['min'], 'max' => $group['max']]) }}
                </summary>
                <ul class="list-disc ps-5">
                    @foreach($group['choices'] as $choice)
                        <li>
                            {{ $choice['name'] }}
                            @if($group['variant']) · {{ __('Variant SKU') }} #{{ $choice['variant_product_id'] }}
                            @elseif(\App\Support\Money::cents($choice['delta'])) · +{{ \App\Support\Money::format($choice['delta']) }}
                            @endif
                            @if($choice['default']) · {{ __('Preselected') }} @endif
                            @unless($choice['active']) · {{ __('Inactive') }} @endunless
                        </li>
                    @endforeach
                </ul>
            </details>
        @empty
            <p>{{ __('This product has no options.') }}</p>
        @endforelse
    </section>
</div>
@endsection
