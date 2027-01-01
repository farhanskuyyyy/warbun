@extends('layouts.customer')
@section('title', __('Shop'))

@section('content')
@php
    $categoryIcons = [
        'bayi' => 'house',
        'camilan' => 'bag-shopping',
        'kebutuhan-rumah' => 'house',
        'kopi-teh' => 'tag',
        'makanan' => 'bag-shopping',
        'minuman' => 'tag',
        'personal-care' => 'shapes',
        'sembako' => 'boxes-stacked',
    ];
    $categoryOrder = array_flip(['sembako', 'makanan', 'minuman', 'camilan']);
    $browseCategories = $categories->sortBy(fn ($category) => $categoryOrder[$category->slug] ?? count($categoryOrder));
@endphp

<div class="landing-page">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="landing-intro">
            <h1 id="landing-title"><span>{{ __('Your neighborhood shop.') }}</span> <span>{{ __('Everyday shopping made easier.') }}</span></h1>
            <form class="landing-search" role="search" action="{{ route('customer.shop') }}" method="GET">
                <label class="sr-only" for="landing-search">{{ __('Search products') }}</label>
                <input id="landing-search" type="search" name="search" placeholder="{{ __('Search products') }}">
                <button type="submit" class="button-primary">{{ __('Search') }}</button>
            </form>
            <div class="landing-shortcuts">
                @if($categories->isNotEmpty())
                    <a href="#categories"><x-icon name="shapes" />{{ __('Categories') }}</a>
                @endif
                <a href="{{ route('customer.history') }}"><x-icon name="receipt" />{{ __('My orders') }}</a>
            </div>
        </div>
        <div class="landing-hero-visual">
            <div class="landing-art">
                <x-storefront-illustration />
            </div>
            <a class="landing-fulfillment" href="#fulfillment">
                <x-icon name="truck" />{{ __('Pickup or delivery. Your choice.') }}<x-icon name="chevron-down" class="landing-fulfillment-arrow" />
            </a>
        </div>
    </section>

    @if($categories->isNotEmpty())
        <section id="categories" class="landing-section" aria-labelledby="landing-categories">
            <div class="landing-section-heading">
                <h2 id="landing-categories">{{ __('Categories') }}</h2>
                <a href="{{ route('customer.shop') }}">{{ __('View all products') }}</a>
            </div>
            <ul class="landing-categories">
                @foreach($browseCategories as $category)
                    <li>
                        <a href="{{ route('customer.shop', ['category' => $category->slug]) }}">
                            <span class="landing-category-icon"><x-icon :name="$categoryIcons[$category->slug] ?? 'box'" /></span>
                            <span>{{ $category->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($featured->isNotEmpty())
        <section class="landing-section" aria-labelledby="landing-shelves">
            <div class="landing-section-heading">
                <h2 id="landing-shelves">{{ __('On our shelves') }}</h2>
            </div>
            <ul class="landing-products">
                @include('customer.partials.landing-products', ['products' => $featured])
            </ul>
        </section>
    @endif

    @if($popular->isNotEmpty())
        <section class="landing-section" aria-labelledby="landing-popular">
            <h2 id="landing-popular">{{ __('Frequently bought') }}</h2>
            <ul class="landing-products landing-popular-products">
                @include('customer.partials.landing-products', ['products' => $popular])
            </ul>
        </section>
    @endif

    <section id="fulfillment" class="landing-section landing-delivery" aria-labelledby="landing-delivery-title">
        <h2 id="landing-delivery-title">{{ __('How to get your order') }}</h2>
        <div class="landing-delivery-options">
            <div>
                <span class="landing-delivery-icon"><x-icon name="store" /></span>
                <h3>{{ __('Pick up at the store') }}</h3>
                <p>{{ __('Choose pickup at checkout and collect your order without a delivery fee.') }}</p>
            </div>
            <div>
                <span class="landing-delivery-icon"><x-icon name="truck" /></span>
                <h3>{{ __('Get it delivered') }}</h3>
                <p>{{ __('Select a delivery address at checkout to see availability and the delivery fee.') }}</p>
            </div>
        </div>
    </section>

    <section class="landing-section landing-help" aria-labelledby="landing-help-title">
        <h2 id="landing-help-title">{{ __('Shopping help') }}</h2>
        <div class="landing-help-questions">
            <details>
                <summary>{{ __('How can I pay?') }}<x-icon name="chevron-down" /></summary>
                <p>{{ __('Choose cash, bank transfer, e-wallet or QR at checkout. Check the payment instructions before placing your order.') }}</p>
            </details>
            <details>
                <summary>{{ __('Where can I track my order?') }}<x-icon name="chevron-down" /></summary>
                <p>{{ __('Sign in and open My orders to see your latest order and payment status.') }}</p>
                <a href="{{ route('customer.history') }}">{{ __('My orders') }}</a>
            </details>
        </div>
    </section>
</div>
@endsection
