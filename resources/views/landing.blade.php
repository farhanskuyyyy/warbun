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
            <p class="landing-fulfillment"><x-icon name="truck" />{{ __('Pickup or delivery. Your choice.') }}</p>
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
                @foreach($featured as $product)
                    <li>
                        <a class="landing-product" href="{{ route('customer.product', $product) }}">
                            <x-product-thumbnail :image="$product->imageUrl()" :icon="$categoryIcons[$product->category?->slug] ?? 'box'"
                                class="landing-product-photo" watermark />
                            <div class="landing-product-details">
                                @if($product->category)
                                    <p>{{ $product->category->name }}</p>
                                @endif
                                <h3>{{ $product->name }}</h3>
                                <strong>{{ \App\Support\Money::format($product->selling_price) }}</strong>
                                <span class="landing-product-quantity" data-product-quantity="{{ $product->id }}"></span>
                                @if($product->current_stock <= 0)
                                    <span class="landing-product-stock">{{ __('Out of stock') }}</span>
                                @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

</div>
@endsection
