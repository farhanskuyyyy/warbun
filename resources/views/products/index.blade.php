@extends('layouts.app')

@section('title', __('Products'))
@section('header', __('Products'))

@section('content')
<div class="space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between flex-wrap gap-3">
        <p class="text-sm text-gray-500" data-cms-table-count="{{ trans_choice('Products found: :count', 10, ['count' => '__COUNT__']) }}">
            {{ trans_choice('Products found: :count', $products->total(), ['count' => $products->total()]) }}
        </p>
        @can('products.create')
            <a href="{{ route('products.create') }}" class="button-primary text-sm">+ {{ __('Add Product') }}</a>
        @endcan
    </div>

    <!-- Filters -->
    <div class="panel border">
        <form method="GET" class="admin-product-filters" role="search" aria-label="{{ __('Search products') }}">
            <label class="field admin-product-search"><span>{{ __('Search products') }}</span>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search name, SKU, barcode...') }}" class="warbun-input text-sm">
            </label>
            <label class="field"><span>{{ __('Category') }}</span><select name="category_id" class="warbun-input text-sm">
                <option value="">{{ __('All Categories') }}</option>
                @foreach(\App\Models\Category::where('is_active', true)->get() as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select></label>
            <label class="field"><span>{{ __('Status') }}</span><select name="status" class="warbun-input text-sm">
                <option value="">{{ __('All Status') }}</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
            </select></label>
            <div class="admin-product-filter-actions">
                <button type="submit" class="button-secondary text-sm">{{ __('Filter') }}</button>
                @if(request()->filled('search') || request()->filled('category_id') || request()->filled('status'))
                    <a href="{{ route('products.index') }}" class="admin-product-filter-reset">{{ __('Clear filters') }}</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-100 overflow-x-auto">
        <x-cms-table :records="$products" class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Product') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('SKU') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Category') }}</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">{{ __('Cost') }}</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">{{ __('Price') }}</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">{{ __('Stock') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Status') }}</th>
                    <th data-dt-order="disable" class="text-right px-4 py-3 font-medium text-gray-600">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                <tr class="border-t border-gray-100">
                    <td class="px-4 py-3">
                        <div class="product-record-name">
                            <div class="font-medium">{{ $product->name }}</div>
                            @if($product->brand)
                                <div class="text-xs text-gray-500">{{ $product->brand->name }}</div>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-500 font-mono text-xs">{{ $product->sku }}</td>
                    <td class="px-4 py-3">{{ $product->category->name }}</td>
                    <td class="px-4 py-3 text-right">{{ \App\Support\Money::format($product->cost_price) }}</td>
                    <td class="px-4 py-3 text-right font-medium">{{ \App\Support\Money::format($product->selling_price) }}</td>
                    <td class="px-4 py-3 text-right">
                        <span class="{{ $product->isOutOfStock() ? 'text-red-600 font-bold' : ($product->isLowStock() ? 'text-orange-500' : '') }}">
                            {{ $product->current_stock }} {{ $product->unit->symbol ?? '' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full {{ $product->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $product->is_active ? __('Active') : __('Inactive') }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <x-crud-action action="view" :href="route('products.show', $product)" />
                            @can('products.update')
                                <x-crud-action action="edit" :href="route('products.edit', $product)" />
                            @endcan
                            @can('products.archive')
                                <form action="{{ route('products.destroy', $product) }}" method="POST"
                                    @include('components.confirm-action-attributes', ['prompt' => __('Archive this product?'), 'actionLabel' => __('Archive product'), 'recordName' => $product->name])>
                                    @csrf
                                    @method('DELETE')
                                    <x-crud-action action="delete" />
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('No products found') }}</td>
                </tr>
                @endforelse
            </tbody>
        </x-cms-table>
    </div>

</div>
@endsection
