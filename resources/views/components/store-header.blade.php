<header class="store-header">
    <nav class="store-nav" aria-label="{{ __('Main navigation') }}">
        <a href="{{ route('landing') }}" class="brand">warbun</a>
        <div class="store-nav-links">
            <a href="{{ route('customer.shop') }}" class="store-nav-link" @if(request()->routeIs('customer.shop')) aria-current="page" @elseif(request()->routeIs('customer.product')) aria-current="location" @endif><x-icon name="store" />{{ __('Shop') }}</a>
            <a href="{{ route('customer.history') }}" class="store-nav-link" @if(request()->routeIs('customer.history')) aria-current="page" @endif><x-icon name="bag-shopping" />{{ __('My orders') }}</a>
        </div>
        <div class="store-tools">
            <a class="cart-link" href="{{ route('customer.cart') }}" title="{{ __('Cart') }}" @if(request()->routeIs('customer.cart')) aria-current="page" @endif>
                <x-icon name="cart-shopping" /><span class="sr-only">{{ __('Cart') }}</span><span data-cart-count class="cart-count">0</span>
            </a>
            @include('components.account-menu', ['storefront' => true])
        </div>
    </nav>
</header>
