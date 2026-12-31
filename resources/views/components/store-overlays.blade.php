<nav class="customer-bottom-nav" aria-label="{{ __('Main navigation') }}">
@foreach([['landing','house','Home'],['customer.shop','store','Shop'],['customer.history','bag-shopping','My orders'],['profile.edit','user','Account']] as [$destination,$icon,$label])<a href="{{ route($destination) }}" @if(request()->routeIs($destination)) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ __($label) }}</span></a>@endforeach
</nav>
<dialog id="store-overlay" class="store-overlay" aria-labelledby="store-overlay-title">
    <header class="dialog-heading"><h2 id="store-overlay-title" aria-live="polite"></h2><button type="button" class="dialog-close" data-store-close aria-label="{{ __('Close') }}"><x-icon name="xmark" /></button></header>
    <x-feedback-toast class="cart-dialog-notice" data-cart-dialog-notice />
    <div data-store-body class="store-overlay-body"></div>
    <footer data-store-footer></footer>
</dialog>
<aside class="store-cart-dock" data-store-dock hidden><button type="button" data-open-cart><x-icon name="cart-shopping"/><span data-dock-count></span><strong data-dock-total></strong><span aria-hidden="true">›</span></button></aside>
<template id="store-product-placeholder"><x-icon name="box" /></template>
<template id="product-thumbnail"><x-product-thumbnail /></template>
<script id="store-overlay-config" type="application/json">{!! json_encode([
'cartImagesUrl'=>route('customer.cart.images'),
'edit'=>__('Edit options'), 'save'=>__('Save item'), 'saved'=>__('Cart item updated.'),
'choose'=>__('Choose your options'), 'itemNote'=>__('Item note (optional)'), 'noOption'=>__('No selection'),
'rule'=>__('Choices: :min–:max'), 'maximumOptions'=>__('Choose up to :max options.'), 'reviewOptions'=>__('Some options from this item are unavailable. Review your choices.'),
'review'=>__('Review current prices and quantities before adding to cart.'),'changed'=>__('Price changed since your order.'),'cart'=>__('Cart'),'quantity'=>__('Quantity'),'productDetails'=>__('Product details'),'subtotal'=>__('Subtotal'),'available'=>__('Available: :count'),'decrease'=>__('Decrease quantity'),'increase'=>__('Increase quantity'),'inCart'=>__(':count in cart'),'limit'=>__('You have reached the available stock.'),'loading'=>__('Loading product…'),'removed'=>__('Removed from cart.'),'remove'=>__('Remove'),'empty'=>__('Your cart is empty'),'checkout'=>__('Review your shopping'),'add'=>__('Add to cart'),'unavailable'=>__('Out of stock'),'error'=>__('We could not load this product. Please try again.'),'retry'=>__('Try again'),'cartUrl'=>route('customer.cart'),'shopUrl'=>route('customer.shop')], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
