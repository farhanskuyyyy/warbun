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
    $canViewOrders = ! auth()->check() || auth()->user()->customer;
@endphp

<div class="landing-page">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="landing-intro">
            <div class="landing-copy">
                <h1 id="landing-title"><span>{{ __('Your neighborhood shop.') }}</span> <span>{{ __('Order from home.') }}</span></h1>
                <p>{{ __('Pantry staples, snacks, and home essentials.') }}</p>
            </div>
            <form class="landing-search" role="search" action="{{ route('customer.shop') }}" method="GET">
                <label class="sr-only" for="landing-search">{{ __('Search products') }}</label>
                <input id="landing-search" type="search" name="search" placeholder="{{ __('Search products') }}">
                <button type="submit" class="button-primary">{{ __('Search') }}</button>
            </form>
            <div class="landing-shortcuts">
                @if($categories->isNotEmpty())
                    <a href="#categories"><x-icon name="shapes" />{{ __('Categories') }}</a>
                @endif
                @if($canViewOrders)<a href="{{ route('customer.history') }}"><x-icon name="receipt" />{{ __('My orders') }}</a>@endif
            </div>
        </div>
        <div class="landing-hero-visual">
            <div class="landing-art">
                <x-storefront-illustration />
            </div>
            <a class="landing-fulfillment" href="#fulfillment">
                <x-icon name="truck" />{{ __('Pickup and delivery') }}<x-icon name="chevron-down" class="landing-fulfillment-arrow" />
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

    <section id="reviews" class="landing-section landing-reviews" aria-labelledby="landing-reviews-title">
        <div class="landing-section-heading">
            <h2 id="landing-reviews-title">{{ __('Customer reviews') }}</h2>
            @if($canViewOrders)<a href="{{ route('customer.history') }}">{{ __('Review an order') }}<x-icon name="arrow-up-right-from-square" /></a>@endif
        </div>
        @if($reviews->isNotEmpty())
            <ul class="landing-review-list">
                @foreach($reviews as $review)
                    <li>
                        <x-review-score :rating="$review->rating" />
                        <blockquote class="review-comment">{{ $review->comment }}</blockquote>
                        <div class="landing-review-source"><x-icon name="check" />{{ __('Verified shopper') }}<time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->translatedFormat('d M Y') }}</time></div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="landing-review-empty">{{ __('No customer reviews yet. You can review an order after it is complete.') }}</p>
        @endif
    </section>

    <section id="help" class="landing-section landing-help" aria-labelledby="landing-help-title">
        <h2 id="landing-help-title">{{ __('Shopping help') }}</h2>
        <div class="landing-help-questions">
            <details>
                <summary>{{ __('How can I pay?') }}<x-icon name="chevron-down" /></summary>
                <p>{{ __('Choose cash, bank transfer, e-wallet or QR at checkout. Check the payment instructions before placing your order.') }}</p>
            </details>
            <details>
                <summary>{{ __('Where can I track my order?') }}<x-icon name="chevron-down" /></summary>
                <p>{{ __('Sign in and open My orders to see your latest order and payment status.') }}</p>
                @if($canViewOrders)<a href="{{ route('customer.history') }}">{{ __('My orders') }}</a>@endif
            </details>
        </div>
    </section>

    <section id="contact" class="landing-section landing-contact" aria-labelledby="landing-contact-title">
        <div>
            <x-icon name="store" class="landing-contact-icon" />
            <h2 id="landing-contact-title">{{ __('Contact the store') }}</h2>
        </div>
        @if(array_filter($publicStore))
            <div><x-store-contact-details :contact="$publicStore" /></div>
        @else
            <p>{{ __('Contact details and opening hours are not available yet.') }}</p>
        @endif
    </section>
</div>
@endsection
