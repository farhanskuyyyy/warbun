@extends('layouts.customer')
@section('title', __('Shop'))

@section('content')
<div class="catalog-heading"><h1>{{ __('Product catalog') }}</h1></div>
<form method="GET" action="{{ route('customer.shop') }}" class="catalog-filters" role="search">
    <div class="field">
        <label for="product-search">{{ __('Search products') }}</label>
        <input id="product-search" type="search" name="search" value="{{ $search }}" placeholder="{{ __('Search products') }}">
    </div>
    <input id="category-filter" type="hidden" name="category" value="{{ $category }}">
</form>
<nav class="catalog-categories" aria-label="{{ __('Shop by category') }}">
    <a data-catalog-category-filter="" href="{{ route('customer.shop', $search === '' ? [] : ['search' => $search]) }}" @if($category === '') aria-current="true" @endif>{{ __('All categories') }}</a>
    @foreach($categories as $option)
        <a data-catalog-category-filter="{{ $option->slug }}" href="{{ route('customer.shop', ['category' => $option->slug] + ($search === '' ? [] : ['search' => $search])) }}" @if($category === $option->slug) aria-current="true" @endif>{{ $option->name }}</a>
    @endforeach
</nav>

<div class="catalog-results">
    <div class="catalog-results-meta">
        <p id="catalog-status" role="status" tabindex="-1">{{ $resultCount }}</p>
        <a data-catalog-clear href="{{ route('customer.shop') }}" @if($search === '' && $category === '') hidden @endif>{{ __('Clear filters') }}</a>
    </div>
    <div class="catalog-view-switch" role="group" aria-label="{{ __('Product display') }}" @if($products->isEmpty()) hidden @endif>
        <button type="button" data-catalog-view="grid" aria-pressed="true" aria-controls="shop-products">{{ __('Grid') }}</button>
        <button type="button" data-catalog-view="list" aria-pressed="false" aria-controls="shop-products">{{ __('List') }}</button>
    </div>
</div>
<div class="catalog-error ui-state ui-state-error" data-catalog-error hidden>
    <p role="alert"></p>
    <button type="button" class="button-secondary" data-catalog-retry>{{ __('Try again') }}</button>
</div>
<div id="catalog-content" aria-busy="false">
    <div data-catalog-loading>
        <div data-skeleton-content>
            <div class="catalog-grid" id="shop-products" data-view="grid">
                @foreach($products as $product)
                    @include('customer.partials.catalog-product', ['product' => $product])
                @endforeach
            </div>
            <div class="catalog-empty ui-state" @if($products->isNotEmpty()) hidden @endif>
                <h2 data-filter-empty="{{ __('No products found') }}" data-catalog-empty="{{ __('No products in the catalog yet') }}">
                    {{ $search !== '' || $category !== '' ? __('No products found') : __('No products in the catalog yet') }}
                </h2>
                <p data-filter-empty="{{ __('Try a different name or choose another category.') }}" data-catalog-empty="{{ __('Check back when the store has added products.') }}">
                    {{ $search !== '' || $category !== '' ? __('Try a different name or choose another category.') : __('Check back when the store has added products.') }}
                </p>
                <a class="button-secondary" data-catalog-clear href="{{ route('customer.shop') }}" @if($search === '' && $category === '') hidden @endif>{{ __('Clear filters') }}</a>
            </div>
        </div>
    </div>
    <div class="catalog-pagination">{{ $products->onEachSide(1)->links('customer.partials.catalog-pagination') }}</div>
</div>
<template id="catalog-product-template">@include('customer.partials.catalog-product', ['product' => null])</template>
<script id="catalog-messages" type="application/json">{!! json_encode([
    'loading' => __('Loading products...'),
    'error' => __('Could not update products. Please try again.'),
    'add' => __('Add to cart'),
    'chooseOptions' => __('Choose your options'),
    'outOfStock' => __('Out of stock'),
    'quantity' => __('Quantity in cart'),
    'decrease' => __('Decrease quantity'),
    'increase' => __('Increase quantity'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection
