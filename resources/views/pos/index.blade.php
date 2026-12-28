@extends('layouts.app')
@section('title', __('POS / Cashier'))
@section('header', __('Point of Sale'))
@section('content')
<x-barcode-camera />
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
<details class="panel pos-shift" @if($errors->has('closing_cash')) open @endif>
    <summary>
        <span><strong>{{ __('Active Shift') }}</strong> <time datetime="{{ $activeShift->opened_at->toAtomString() }}">{{ $activeShift->opened_at->translatedFormat('d M Y H:i') }}</time></span>
        <span class="pos-shift-action">{{ __('Close Shift') }}</span>
    </summary>
    <form action="{{ route('pos.close-shift') }}" method="POST" class="pos-shift-form">
        @csrf
        <label class="field">{{ __('Closing cash') }}<input name="closing_cash" type="number" min="0" step="0.01" inputmode="decimal" value="{{ old('closing_cash') }}" required></label>
        <button class="button-primary">{{ __('Confirm shift closure') }}</button>
    </form>
</details>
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
        <a id="lastReceiptLink" class="button-secondary" target="_blank" rel="noopener" hidden>{{ __('Print receipt') }}</a>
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
        <p id="productState" role="status"></p>
        <button id="retryProductsBtn" type="button" class="button-secondary" hidden>{{ __('Try again') }}</button>
        <div id="productList" class="pos-product-grid"></div>
        <button id="moreProductsBtn" type="button" class="button-secondary" hidden>{{ __('Load more products') }}</button>
    </section>
    <section class="panel pos-cart-panel" id="pos-cart-panel">
        <header class="pos-cart-heading">
            <h2 class="pos-section-title">{{ __('Cart') }}</h2>
            <span id="posCartCount" role="status"></span>
        </header>
        <div id="cartItems"></div>
        <form id="saleForm" class="space-y-3 mt-4">
            <fieldset class="pos-fulfillment"><legend>{{ __('Order type') }}</legend><label><input type="radio" name="fulfillment_type" value="in_store" checked><span>{{ __('Direct sale') }}</span></label><label><input type="radio" name="fulfillment_type" value="delivery"><span><x-icon name="truck" />{{ __('Delivery') }}</span></label></fieldset>
            <div class="pos-customer-heading"><label for="customerId">{{ __('Customer') }}</label>@can('customers.create')<button id="newCustomerBtn" type="button" class="button-secondary"><x-icon name="user-plus" />{{ __('Add customer') }}</button>@endcan</div>
            <label class="field"><span class="sr-only">{{ __('Customer') }}</span><select id="customerId"><option value="">{{ __('Walk-in customer') }}</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>@endforeach</select></label>
            <div id="deliveryFields" class="pos-delivery-fields" hidden>
                <x-address-selector address-id="shippingAddress" address-name="shipping_address" point-id="posDelivery" />
                <p>{{ __('Shipping fee') }}: <strong id="shippingFee"></strong></p>
                <p>{{ __('Choose a customer and verify the recipient address and phone number.') }}</p>
                <p id="posDeliveryError" class="pos-inline-error" role="alert"></p>
                <button id="posDeliveryRetry" type="button" class="button-secondary" hidden>{{ __('Retry shipping estimate') }}</button>
            </div>
            <div class="pos-cart-total">
                <p><span>{{ __('Total') }}</span><strong id="total">Rp 0</strong></p>
                <button type="button" class="button-primary w-full" data-pos-checkout-open aria-haspopup="dialog" aria-controls="pos-checkout-dialog" disabled>{{ __('Payment') }}</button>
            </div>
            <dialog id="pos-checkout-dialog" class="store-overlay" aria-labelledby="pos-checkout-title">
                <header>
                    <h2 id="pos-checkout-title">{{ __('Payment') }}</h2>
                    <button type="button" data-pos-checkout-close aria-label="{{ __('Close') }}">×</button>
                </header>
                <div class="store-overlay-body pos-payment-body">
                    <div class="pos-payment-total">
                        <span>{{ __('Total') }}</span>
                        <strong id="paymentTotal">Rp 0</strong>
                    </div>

                    <fieldset id="paymentMethod" class="pos-payment-methods">
                        <legend>{{ __('Payment Method') }}</legend>
                        @foreach(['cash', 'transfer', 'ewallet', 'qr', 'debt'] as $method)
                            <label>
                                <input type="radio" name="payment_method" value="{{ $method }}" @checked($method === 'cash')>
                                <span>{{ __('status.'.$method) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    <p id="creditInfo" class="pos-credit-info" role="status"></p>
                    <button id="chooseCreditCustomer" class="button-secondary" type="button" hidden>{{ __('Choose customer') }}</button>

                    <div class="pos-payment-entry">
                        <label class="field" for="paidAmount">
                            <span id="paidAmountLabel">{{ __('Paid amount') }}</span>
                            <span class="pos-payment-amount">
                                <span aria-hidden="true">Rp</span>
                                <input id="paidAmount" type="number" inputmode="decimal" min="0" step="0.01" value="0" required autofocus
                                    aria-describedby="paymentHint depositHelp">
                            </span>
                        </label>
                        <button id="exactAmount" type="button" class="button-secondary">{{ __('Use exact total') }}</button>
                    </div>
                    <p id="paymentHint" class="pos-credit-info" role="status"></p>
                    <p id="depositHelp" class="pos-credit-info" hidden>{{ __('For credit, enter the cash deposit or 0. The remainder becomes debt. For full payment, select another payment method.') }}</p>

                    <p id="paymentChange" class="pos-payment-result">
                        <span>{{ __('Change') }}</span>
                        <strong id="changeTotal" aria-live="polite">Rp 0</strong>
                    </p>
                    <p id="debtPreview" class="pos-payment-result" role="status" hidden></p>

                    <details id="posPaymentOptions" class="pos-payment-options">
                        <summary>{{ __('Sale options') }}</summary>
                        <div class="pos-payment-option-fields">
                            @can('sales.override-discount')
                                <label class="field">{{ __('Discount') }}<input id="discount" type="number" inputmode="decimal" min="0" step="0.01" value="0"></label>
                            @endcan
                            <label class="field">{{ __('Order notes') }}<input id="saleNotes" maxlength="2000"></label>
                            <label class="field">
                                {{ __('Receipt paper') }}
                                <select id="receiptPaper"><option value="80">80 mm</option><option value="58">58 mm</option></select>
                            </label>
                        </div>
                    </details>
                    <label class="pos-print-choice"><input id="printReceipt" type="checkbox" checked><span>{{ __('Open receipt in a new tab after payment') }}</span></label>
                </div>
                <footer>
                    <p id="saleError" role="alert"></p>
                    <button id="payBtn" type="submit" class="button-primary w-full" disabled>{{ __('Complete sale') }}</button>
                </footer>
            </dialog>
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
<dialog id="productDialog" class="pos-customer-dialog pos-product-dialog" aria-labelledby="productDialogTitle">
    <div class="pos-customer-heading"><h2 id="productDialogTitle"></h2><button id="closeProductBtn" type="button" class="button-secondary" aria-label="{{ __('Close') }}"><x-icon name="xmark" /></button></div>
    <x-product-thumbnail id="productDialogPhoto" />
    <p id="productDialogPrice" class="product-dialog-price"></p><p id="productDialogDescription"></p>
    <dl class="product-dialog-facts"><div><dt>{{ __('SKU') }}</dt><dd id="productDialogSku"></dd></div><div><dt>{{ __('Barcode') }}</dt><dd id="productDialogBarcode"></dd></div><div><dt>{{ __('Category') }}</dt><dd id="productDialogCategory"></dd></div><div><dt>{{ __('Stock') }}</dt><dd id="productDialogStock"></dd></div><div><dt>{{ __('Location') }}</dt><dd id="productDialogLocation"></dd></div></dl>
    <p id="productDialogError" role="alert" class="text-red-700"></p><button id="addProductBtn" type="button" class="button-primary w-full">{{ __('Add to cart') }}</button>
</dialog>
<template id="product-thumbnail"><x-product-thumbnail /></template>
<script id="pos-config" type="application/json">{!! json_encode([
    'deliveryQuoteUrl'=>route('pos.delivery-quote'), 'customerUrl' => route('pos.customers'), 'shippingCost' => \Illuminate\Support\Facades\DB::table('store_settings')->where('key','shipping_cost')->value('value') ?? '10000',
    'customers' => $customers->map(fn($c) => ['id'=>$c->id,'name'=>$c->name,'phone'=>$c->phone,'address'=>$c->address,'latitude'=>$c->latitude,'longitude'=>$c->longitude,'eligible'=>(bool)($c->user?->is_active && $c->can_use_debt && $c->debt_status === 'eligible' && (!$c->debtAccount || $c->debtAccount->status === 'active')), 'available'=>\App\Support\Money::decimal(max(0,\App\Support\Money::cents($c->credit_limit)-\App\Support\Money::cents($c->debtAccount?->outstanding_balance ?? $c->outstanding_balance)))]),
    'productsUrl' => route('pos.products'), 'barcodeUrl' => route('pos.barcode'), 'saleUrl' => route('pos.process-sale'),
    'csrf' => csrf_token(), 'activeShift' => (bool) $activeShift, 'locale' => app()->getLocale() === 'id' ? 'id-ID' : 'en-US',
    'text' => ['loading' => __('Loading products...'), 'empty' => __('No products found'), 'error' => __('Unable to load products. Try searching again.'),
        'availableCredit'=>__('Available credit'), 'notEligible'=>__('Credit is unavailable. Select a registered customer with approved credit.'), 'debtRemaining'=>__('Debt remaining'), 'creditExceeded'=>__('Debt exceeds available credit.'), 'savedCustomer'=>__('Customer saved and selected.'), 'saveCustomer'=>__('Save and select customer'), 'customerFailed'=>__('Unable to save customer. Check the details and retry.'),
        'deposit'=>__('Cash deposit'), 'paidAmount'=>__('Paid amount'), 'unassigned'=>__('Location not assigned'), 'viewDetails'=>__('View product details'), 'unavailable'=>__('Not provided'),
        'emptyCart' => __('Find or scan a product to start a sale.'), 'stock' => __('Stock'), 'remove' => __('Remove'), 'processing' => __('Processing...'),
        'add' => __('Add'), 'addProduct' => __('Add :product to cart'), 'inCart' => __(':count in cart'), 'singleItemCount' => __(':count item'), 'itemCount' => __(':count items'),
        'deliveryFailed' => __('Unable to estimate shipping. Check the address and try again.'),
        'pay' => __('Complete sale'), 'failed' => __('Unable to process sale. Retry with the same cart.'),
        'saleComplete' => __('Sale completed!'),
        'receiptTabBlocked' => __('Sale completed. Use Print receipt to open the receipt in a new tab.'),
        'shortfall' => __('Payment is short by :amount.'),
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
