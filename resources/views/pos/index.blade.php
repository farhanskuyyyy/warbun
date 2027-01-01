@extends('layouts.app')
@section('title', __('POS / Cashier'))
@section('header', __('Point of Sale'))
@section('content')
<x-barcode-camera />
<section id="pos-sale-recovery" class="panel pos-sale-recovery" aria-labelledby="pos-recovery-title" hidden>
    <header>
        <h2 id="pos-recovery-title" class="pos-section-title" tabindex="-1">{{ __('Last transaction') }}</h2>
        <strong data-pos-recovery-total></strong>
    </header>
    <p role="status" data-pos-recovery-message></p>
    <div class="pos-recovery-actions">
        <button type="button" class="button-primary" data-pos-recovery-retry hidden>{{ __('Retry same transaction') }}</button>
        <button type="button" class="button-primary" data-pos-recovery-check>{{ __('Check transaction') }}</button>
        <a class="button-primary" target="_blank" rel="noopener" data-pos-recovery-receipt hidden>{{ __('Open receipt') }}</a>
        <button type="button" class="button-secondary" data-pos-recovery-continue hidden>{{ __('Continue selling') }}</button>
    </div>
</section>
@if(session()->has('closed_shift_variance'))
    <div class="panel pos-shift-receipt">
        <p>{{ __('Cash variance') }} <strong>{{ \App\Support\Money::format(session('closed_shift_variance')) }}</strong></p>
        <a href="{{ route('shifts.index') }}">{{ __('View shift history') }}</a>
    </div>
@endif
@if(!$activeShift)
<section class="panel pos-shift">
    <p>{{ __('Open a shift before making sales.') }}</p>
    <form action="{{ route('pos.open-shift') }}" method="POST" class="pos-shift-form">
        @csrf
        <label class="field">{{ __('Opening cash') }}<input name="opening_cash" type="number" min="0" step="0.01" inputmode="decimal" value="{{ old('opening_cash') }}" required></label>
        <button class="button-primary">{{ __('Open Shift') }}</button>
    </form>
</section>
@else
    @include('pos.close-shift')
@endif
<button type="button" class="button-primary pos-mobile-cart" aria-expanded="false" aria-controls="pos-cart-dialog" data-pos-cart-toggle>
    <span><x-icon name="cart-shopping" /> {{ __('Cart') }} <span id="posDockCount"></span></span>
    <strong id="posDockTotal">Rp 0</strong>
</button>
<div class="pos-workbench">
    <section class="panel pos-products" aria-labelledby="posProductsHeading">
        <h2 id="posProductsHeading" class="pos-section-title">{{ __('Products') }}</h2>
        <div class="pos-lookup">
            <label class="field pos-search-field">{{ __('Search product or barcode') }}<input id="productSearch" type="search" maxlength="255" autocomplete="off" placeholder="{{ __('Name, SKU, or barcode') }}" aria-controls="productList"></label>
            <form id="barcodeForm" class="pos-scanner">
                <label class="field" for="barcodeInput"><span class="sr-only">{{ __('Scan barcode') }}</span><input id="barcodeInput" type="text" maxlength="50" autocomplete="off" spellcheck="false" placeholder="{{ __('Scan barcode') }}" aria-describedby="scannerHelp" @disabled(!$activeShift)></label>
                <button id="scanBtn" type="submit" class="button-secondary" @disabled(!$activeShift)>{{ __('Add scanned item') }}</button>
                <p id="scannerHelp" class="sr-only">{{ __('Use a USB or Bluetooth keyboard scanner with an Enter suffix. Click this field before scanning.') }}</p>
            </form>
        </div>
        <x-barcode-scan-actions target="barcodeInput" submit="barcodeForm" :disabled="!$activeShift" />
        <p id="scanState" class="pos-scan-state" role="status"></p>
        <a id="lastReceiptLink" class="button-secondary" target="_blank" rel="noopener" hidden>{{ __('Open receipt') }}</a>
        <details class="shelf-overview" aria-labelledby="posShelvesHeading"><summary>{{ __('Choose shelf') }}</summary>
            <div class="shelf-heading"><h2 id="posShelvesHeading">{{ __('Shelf minimap') }}</h2>@can('products.view')<a href="{{ route('shelves.index') }}">{{ __('Product placement') }}</a>@endcan</div>
            <p>{{ __('Choose a shelf, then a product to see details and add it. Numbers identify shelves, not floor positions.') }}</p>
            <div class="shelf-map" role="group" aria-label="{{ __('Filter by shelf') }}">
                <button type="button" class="shelf-tile" data-pos-shelf="" aria-pressed="true" aria-controls="productList"><x-icon name="boxes-stacked" /><strong>{{ __('All shelves') }}</strong><span>{{ __('Browse all') }}</span></button>
                @foreach($shelves as $shelf)<button type="button" class="shelf-tile" data-pos-shelf="{{ $shelf->id }}" aria-pressed="false" aria-controls="productList"><span class="shelf-number">{{ $shelf->number }}</span><strong>{{ $shelf->name }}</strong><span>{{ $shelf->products_count }} {{ __('available products') }}</span></button>@endforeach
                <button type="button" class="shelf-tile" data-pos-shelf="unassigned" aria-pressed="false" aria-controls="productList"><x-icon name="box" /><strong>{{ __('Unassigned') }}</strong><span>{{ __('Without location') }}</span></button>
            </div>
            @if($shelves->isEmpty())<p class="mt-3">{{ __('No shelves yet. Create shelves in Product placement; products remain available below.') }}</p>@endif
        </details>
        <div class="pos-category-filter">
            <div class="pos-categories" role="group" aria-label="{{ __('Filter by category') }}">
                <button type="button" class="pos-category-button" data-pos-category="" aria-pressed="true" aria-controls="productList">{{ __('All categories') }}</button>
                @foreach($categories as $category)<button type="button" class="pos-category-button" data-pos-category="{{ $category->id }}" aria-pressed="false" aria-controls="productList">{{ $category->name }}</button>@endforeach
            </div>
        </div>
        <section id="posFrequent" class="pos-frequent workspace-simple-only" aria-labelledby="posFrequentHeading" hidden>
            <h3 id="posFrequentHeading">{{ __('Frequently sold') }}</h3>
            <ul id="posFrequentList" class="pos-frequent-list"></ul>
        </section>
        <p id="productState" role="status"></p>
        <div id="posCatalogError" class="ui-state ui-state-error" hidden>
            <p role="alert">{{ __('Unable to load products. Try searching again.') }}</p>
            <button id="retryProductsBtn" type="button" class="button-secondary">{{ __('Try again') }}</button>
        </div>
        <div id="posCatalogEmpty" class="ui-state" hidden>
            <h3 role="status" data-pos-empty-heading></h3>
            <p data-pos-empty-help></p>
            <button id="resetProductFilters" type="button" class="button-secondary">{{ __('Clear filters') }}</button>
        </div>
        <div data-pos-product-loading>
            <div id="productList" class="pos-product-grid" data-skeleton-content></div>
        </div>
        <button id="moreProductsBtn" type="button" class="button-secondary" hidden>{{ __('Load more products') }}</button>
    </section>
    <section class="panel pos-cart-panel" id="pos-cart-panel">
        <header class="pos-cart-heading">
            <h2 class="pos-section-title">{{ __('Cart') }}</h2>
            <span id="posCartCount" role="status"></span>
        </header>
        <div id="cartItems"></div>
        <form id="saleForm" class="space-y-3 mt-4">
            <div class="pos-cart-total">
                <p><span>{{ __('Total') }}</span><strong id="total">Rp 0</strong></p>
                <button type="button" class="button-primary w-full" data-pos-checkout-open aria-haspopup="dialog" aria-controls="pos-checkout-dialog" disabled>{{ __('Payment') }}</button>
            </div>
            @include('pos.checkout-dialog')
        </form>
    </section>
</div>
<dialog id="pos-cart-dialog" class="store-overlay" aria-labelledby="pos-cart-title"><header><h2 id="pos-cart-title">{{ __('Cart') }}</h2><button type="button" data-pos-cart-close aria-label="{{ __('Close') }}">×</button></header><div class="store-overlay-body" data-pos-cart-body></div></dialog>
@can('customers.create')
<dialog id="customerDialog" class="pos-customer-dialog" aria-labelledby="customerDialogTitle">
    <div class="pos-customer-heading"><h2 id="customerDialogTitle">{{ __('New customer') }}</h2><button id="closeCustomerBtn" type="button" class="button-secondary" aria-label="{{ __('Close') }}"><x-icon name="xmark" /></button></div>
    <p>{{ __('Save customer details and return to this sale. Credit requires separate approval.') }}</p>
    <form id="customerForm" class="space-y-4 mt-5">
        <label class="field">{{ __('Name') }}<input name="name" required maxlength="255" autocomplete="name"></label>
        <label class="field">{{ __('Phone') }}<input name="phone" type="tel" required maxlength="20" autocomplete="tel"></label>
        <label class="field">{{ __('Address') }}<textarea name="address" required maxlength="2000" rows="3" autocomplete="street-address"></textarea></label><x-delivery-point id="newCustomerDelivery" latitude-name="latitude" longitude-name="longitude" />
        <label class="pos-print-choice"><input id="createCustomerAccount" type="checkbox" name="create_account"><span>{{ __('Create customer login account') }}</span></label>
        <div id="customerAccountFields" class="space-y-4" hidden><label class="field">{{ __('Email') }}<input name="email" type="email" maxlength="255" autocomplete="email"></label><label class="field">{{ __('Password') }}<input name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password"></label><label class="field">{{ __('Confirm Password') }}<input name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password"></label></div>
        <p id="customerError" role="alert" class="text-red-700"></p><button id="saveCustomerBtn" class="button-primary w-full">{{ __('Save and select customer') }}</button>
    </form>
</dialog>
@endcan
<dialog id="productDialog" class="warbun-dialog form-dialog pos-product-dialog" aria-labelledby="productDialogTitle">
    <x-dialog-heading title="" title-id="productDialogTitle" close-id="closeProductBtn" />
    <div class="dialog-content product-dialog-content">
        <div class="product-dialog-summary">
            <x-product-thumbnail id="productDialogPhoto" />
            <div>
                <p id="productDialogPrice" class="product-dialog-price"></p>
                <p id="productDialogDescription"></p>
            </div>
        </div>
        <dl class="product-dialog-facts"><div><dt>{{ __('SKU') }}</dt><dd id="productDialogSku"></dd></div><div><dt>{{ __('Barcode') }}</dt><dd id="productDialogBarcode"></dd></div><div><dt>{{ __('Category') }}</dt><dd id="productDialogCategory"></dd></div><div><dt>{{ __('Stock') }}</dt><dd id="productDialogStock"></dd></div><div><dt>{{ __('Location') }}</dt><dd id="productDialogLocation"></dd></div></dl>
        <p id="productDialogError" role="alert" class="text-red-700"></p>
    </div>
    <footer class="dialog-actions"><button id="addProductBtn" type="button" class="button-primary">{{ __('Add to cart') }}</button></footer>
</dialog>
<template id="product-thumbnail"><x-product-thumbnail /></template>
<script id="pos-config" type="application/json">{!! json_encode([
    'deliveryQuoteUrl'=>route('pos.delivery-quote'), 'customerUrl' => route('pos.customers'), 'shippingCost' => \Illuminate\Support\Facades\DB::table('store_settings')->where('key','shipping_cost')->value('value') ?? '10000',
    'customers' => $customers->map(fn($c) => ['id'=>$c->id,'name'=>$c->name,'phone'=>$c->phone,'address'=>$c->address,'latitude'=>$c->latitude,'longitude'=>$c->longitude,'eligible'=>(bool)($c->user?->is_active && $c->can_use_debt && $c->debt_status === 'eligible' && (!$c->debtAccount || $c->debtAccount->status === 'active')), 'available'=>\App\Support\Money::decimal(max(0,\App\Support\Money::cents($c->credit_limit)-\App\Support\Money::cents($c->debtAccount?->outstanding_balance ?? $c->outstanding_balance)))]),
    'productsUrl' => route('pos.products'), 'barcodeUrl' => route('pos.barcode'), 'saleUrl' => route('pos.process-sale'), 'saleStatusUrl' => route('pos.sale-status'),
    'frequentProductsUrl' => route('pos.frequent-products'),
    'csrf' => csrf_token(), 'activeShift' => $activeShift?->id, 'locale' => app()->getLocale() === 'id' ? 'id-ID' : 'en-US',
    'text' => ['loading' => __('Loading products...'), 'empty' => __('No products found'),
        'emptyCatalog' => __('No products in the catalog yet'), 'emptyCatalogHelp' => __('Products can be added from the product catalog in the workspace.'),
        'emptyFilterHelp' => __('Try a different name or choose another category.'),
        'availableCredit'=>__('Available credit'), 'notEligible'=>__('Credit is unavailable. Select a registered customer with approved credit.'), 'debtRemaining'=>__('Debt remaining'), 'creditExceeded'=>__('Debt exceeds available credit.'), 'savedCustomer'=>__('Customer saved and selected.'), 'saveCustomer'=>__('Save and select customer'), 'customerFailed'=>__('Unable to save customer. Check the details and retry.'),
        'deposit'=>__('Cash deposit'), 'paidAmount'=>__('Paid amount'), 'unassigned'=>__('Location not assigned'), 'viewDetails'=>__('View product details'), 'unavailable'=>__('Not provided'),
        'emptyCart' => __('Find or scan a product to start a sale.'), 'stock' => __('Stock'), 'remove' => __('Remove'), 'processing' => __('Processing...'),
        'add' => __('Add'), 'addProduct' => __('Add :product to cart'), 'inCart' => __(':count in cart'), 'singleItemCount' => __(':count item'), 'itemCount' => __(':count items'),
        'deliveryFailed' => __('Unable to estimate shipping. Check the address and try again.'),
        'pay' => __('Complete sale'), 'failed' => __('Unable to process sale. Retry with the same cart.'),
        'saleComplete' => __('Sale completed!'),
        'receiptTabBlocked' => __('Sale completed. Use Open receipt to view the receipt in a new tab.'),
        'recoveryPending' => __('The payment status is uncertain. Check the transaction before continuing.'),
        'recoveryKeepTab' => __('The payment status is uncertain. Check the transaction before reloading this tab.'),
        'recoveryChecking' => __('Checking transaction…'),
        'recoveryCheckFailed' => __('Could not check the transaction. Check your connection and try again.'),
        'recoverySignIn' => __('Sign in again, then check the transaction in this tab.'),
        'recoveryNotFound' => __('The transaction has not been found. You can retry the same transaction.'),
        'recoveryForbidden' => __('Your account cannot resend this transaction. Ask the person in charge to review it.'),
        'recoveryShiftClosed' => __('This shift ended before the transaction was recorded. Check the cash before starting a new sale.'),
        'recoveryRecorded' => __('The transaction is recorded. You can open the receipt or continue selling.'),
        'recoveryReceiptUnavailable' => __('The transaction is recorded and its receipt is unavailable.'),
        'walkIn' => __('Walk-in customer'), 'chooseCustomer' => __('Choose customer'),
        'noCustomers' => __('No customers match your search.'),
        'refineCustomerSearch' => __('Search by name or phone to narrow the list.'),
        'shortfall' => __('Payment is short by :amount.'),
        'cashReceived' => __('Cash received from customer'), 'enterCash' => __('Enter the cash received.'),
        'discountAboveSubtotal' => __('The discount cannot exceed the subtotal.'),
        'zeroTotal' => __('The sale total must be greater than zero. Check the discount.'),
        'depositTooHigh' => __('The deposit must be below the total. Select another payment method to pay in full.'),
        'increase' => __('Increase quantity'), 'decrease' => __('Decrease quantity'), 'scanReady' => __('Ready to scan.'),
        'scanning' => __('Looking up barcode...'), 'scanFailed' => __('Unable to read this barcode. Try scanning again.'),
        'added' => __('Added to cart'), 'stockLimit' => __('Quantity exceeds available stock.'),
        'tooMany' => __('The cart can contain up to 100 different products.'), 'shift' => __('Open a shift before making sales.')],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@include('components.delivery-map-dialog')
@include('components.address-book', ['mode' => 'pos'])
@endsection
