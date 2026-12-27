@extends('layouts.customer')
@section('title', __('Shop'))
@section('content')
<section class="store-hero">
    <div class="hero-copy">
        <h1><span>{{ __('Your neighborhood shop.') }}</span> <span>{{ __('Everyday shopping made easier.') }}</span></h1>
        <p class="hero-description">{{ __('Browse the catalog, order for pickup or delivery, and track your purchases.') }}</p>
        <div class="hero-actions">
            <a href="{{ route('customer.shop') }}" class="button-primary">{{ __('Browse products') }} <span aria-hidden="true">↗</span></a>
            <a href="{{ route('customer.history') }}" class="button-secondary">{{ __('My orders') }}</a>
        </div>
        <p class="hero-note"><x-icon name="truck" />{{ __('Pickup or delivery. Your choice.') }}</p>
    </div>
    <div class="warbun-storefront">
        <x-storefront-illustration />
    </div>
</section>
<section class="category-section"><div class="section-heading"><h2>{{ __('Shop by category') }}</h2><a href="{{ route('customer.shop') }}">{{ __('View all products') }} ↗</a></div><div class="category-list">@forelse($categories as $category)<a href="{{ route('customer.shop', ['category' => $category->slug]) }}"><span>{{ $category->name }}</span><span aria-hidden="true">↗</span></a>@empty<a href="{{ route('customer.shop') }}">{{ __('Browse products') }} ↗</a>@endforelse</div></section>
<section class="landing-featured"><h2>{{ __('On our shelves') }}</h2><div class="catalog-grid">@foreach($featured as $product)<a class="catalog-product" href="{{ route('customer.product',$product) }}"><div class="product-placeholder">{{ $product->category?->name }}</div><div class="catalog-product-info"><h3>{{ $product->name }}</h3><strong>{{ \App\Support\Money::format($product->selling_price) }}</strong></div></a>@endforeach</div></section>
<section class="shopping-guide">
    <p class="eyebrow">{{ __('From shelf to home') }}</p>
    <div>
        <h2>{{ __('Choose. Order. Collect.') }}</h2>
        <p>{{ __('Add your essentials to the cart, choose pickup or delivery at checkout, and follow your order from your account.') }}</p>
        @if(auth()->user()?->customer)<a href="{{ route('customer.history') }}">{{ __('My orders') }} ↗</a>@else<a href="{{ route('customer.shop') }}">{{ __('Browse products') }} ↗</a>@endif
    </div>
</section>
@endsection
