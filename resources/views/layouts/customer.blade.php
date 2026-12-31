<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"><head>@include('components.theme-init')<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Warbun · @yield('title', __('Shop'))</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="store-shell">
<a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
@include('components.store-header')
<x-feedback-toast id="cart-notice" class="cart-notice" :cart-link="!request()->routeIs('customer.cart')" />
<script id="shopping-messages" type="application/json">{!! json_encode([
    'inCart' => __(':count in cart'),
    'added' => __('Items added to cart: :count.'),
    'addedProduct' => __('Added to cart: :count × :product.'),
    'limit' => __('You have reached the available stock.'),
    'saveFailed' => __('Your cart could not be saved. Please try again.'),
    'chooseQuantity' => __('Choose a quantity to add.'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<main id="main" class="store-content" tabindex="-1">@include('components.feedback') @yield('content')</main>
@include('components.action-confirmation')
<footer class="store-footer">
    <div class="footer-top">
        <div><a href="{{ route('landing') }}" class="brand">warbun</a><p>{{ __('Everyday shopping, a little easier.') }}</p></div>
        <nav aria-label="{{ __('Footer navigation') }}">
            <a href="{{ route('customer.shop') }}">{{ __('Browse products') }}</a>
            <a href="{{ route('customer.cart') }}">{{ __('Cart') }}</a>
            @auth
                @if(auth()->user()->customer)<a href="{{ route('customer.history') }}">{{ __('My orders') }}</a>@else<a href="{{ route('profile.edit') }}">{{ __('Profile') }}</a>@endif
            @else
                <a href="{{ route('register') }}">{{ __('Create an account') }}</a>
            @endauth
        </nav>
    </div>
    <div class="footer-bottom"><span>© {{ date('Y') }} Warbun</span><span>{{ __('Pickup or delivery. Your choice.') }}</span></div>
</footer>@include('components.store-overlays')@stack('scripts')</body></html>
