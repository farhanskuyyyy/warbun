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
@endphp

<div class="landing-page">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="landing-intro">
            <h1 id="landing-title"><span>{{ __('Your neighborhood shop.') }}</span> <span>{{ __('Everyday shopping made easier.') }}</span></h1>
            <p>{{ __('Browse the catalog, order for pickup or delivery, and track your purchases.') }}</p>

            <form class="landing-search" role="search" action="{{ route('customer.shop') }}" method="GET">
                <label class="sr-only" for="landing-search">{{ __('Search products') }}</label>
                <input id="landing-search" type="search" name="search" placeholder="{{ __('Search products') }}">
                <button type="submit" class="button-primary">{{ __('Search') }}</button>
            </form>
            <div class="landing-shortcuts">
                @if($categories->isNotEmpty())
                    <a href="#categories"><x-icon name="shapes" />{{ __('Shop by category') }}</a>
                @endif
                <a href="{{ route('customer.history') }}"><x-icon name="receipt" />{{ __('My orders') }}</a>
            </div>
        </div>
        <div class="landing-hero-visual">
            <div class="landing-hero-image">
                <img src="{{ asset('images/warbun-counter.webp') }}"
                    srcset="{{ asset('images/warbun-counter-small.webp') }} 640w, {{ asset('images/warbun-counter.webp') }} 1200w"
                    sizes="(max-width: 680px) 100vw, (max-width: 1320px) 48vw, 600px"
                    width="1200" height="900" alt="" fetchpriority="high">
            </div>
            <p class="landing-fulfillment"><x-icon name="truck" />{{ __('Pickup or delivery. Your choice.') }}</p>
        </div>
    </section>

    @if($categories->isNotEmpty())
        <section id="categories" class="landing-section" aria-labelledby="landing-categories">
            <h2 id="landing-categories">{{ __('Shop by category') }}</h2>
            <ul class="landing-categories">
                @foreach($categories as $category)
                    <li>
                        <a href="{{ route('customer.shop', ['category' => $category->slug]) }}">
                            <span class="landing-category-icon"><x-icon :name="$categoryIcons[$category->slug] ?? 'box'" /></span>
                            <span>{{ $category->name }}</span>
                            <span class="landing-arrow" aria-hidden="true">↗</span>
                        </a>
                    </li>
                @endforeach
                <li>
                    <a href="{{ route('customer.shop') }}" class="landing-all-categories">
                        <span class="landing-category-icon"><x-icon name="store" /></span>
                        <span>{{ __('View all products') }}</span>
                        <span class="landing-arrow" aria-hidden="true">↗</span>
                    </a>
                </li>
            </ul>
        </section>
    @endif

    @if($featured->isNotEmpty())
        <section class="landing-section" aria-labelledby="landing-shelves">
            <div class="landing-section-heading">
                <h2 id="landing-shelves">{{ __('On our shelves') }}</h2>
                <a href="{{ route('customer.shop') }}">{{ __('Browse products') }} <span aria-hidden="true">↗</span></a>
            </div>
            <ul class="landing-products">
                @foreach($featured as $product)
                    <li>
                        <a class="landing-product" href="{{ route('customer.product', $product) }}">
                            <div class="landing-product-image">
                                @if($product->image)
                                    <img loading="lazy" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" alt="">
                                @else
                                    <x-icon :name="$categoryIcons[$product->category?->slug] ?? 'box'" />
                                @endif
                            </div>
                            <div class="landing-product-details">
                                @if($product->category)
                                    <p>{{ $product->category->name }}</p>
                                @endif
                                <h3>{{ $product->name }}</h3>
                                <strong>{{ \App\Support\Money::format($product->selling_price) }}</strong>
                                <span class="landing-product-action">
                                    {{ $product->current_stock > 0 ? __('View product details') : __('Out of stock') }}
                                    <span aria-hidden="true">↗</span>
                                </span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="landing-guide" aria-labelledby="landing-guide-title">
        <div>
            <h2 id="landing-guide-title">{{ __('Choose. Order. Collect.') }}</h2>
            <p>{{ __('Add your essentials to the cart, choose pickup or delivery at checkout, and follow your order from your account.') }}</p>
        </div>
        <a href="{{ route('customer.cart') }}" class="button-primary"><x-icon name="cart-shopping" />{{ __('Cart') }}</a>
    </section>
</div>
@endsection
