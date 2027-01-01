@extends('layouts.app')

@section('title', __('Receive stock'))
@section('header', __('Receive stock'))
@section('heading-actions')
    <a class="button-secondary record-heading-action" href="{{ route('inventory.index') }}">{{ __('Back to inventory') }}</a>
@endsection

@section('content')
@php
    $restoring = old('request_key') === $requestKey;
    $oldReference = $restoring && is_string(old('supplier_reference')) ? old('supplier_reference') : '';
    $oldNotes = $restoring && is_string(old('notes')) ? old('notes') : '';
@endphp
<form class="stock-receipt-form" data-stock-receipt-form action="{{ route('inventory.receipts.store') }}" method="POST"
    data-count="{{ __(':count products') }}" data-current="{{ __('Current Stock') }}" data-remove="{{ __('Remove :product') }}"
    data-empty="{{ __('No products match the search.') }}" data-limit="{{ __('A receipt can contain up to 50 products.') }}"
    data-unavailable="{{ __('Some products are no longer available. Review the receiving list before saving.') }}">
    @csrf
    <input type="hidden" name="request_key" value="{{ $requestKey }}">

    <div class="stock-receipt-layout">
        <section class="panel stock-receipt-items" aria-labelledby="receipt-items-title">
            <div class="stock-receipt-heading">
                <h2 id="receipt-items-title">{{ __('Products received') }}</h2>
                <span data-receipt-count role="status">{{ __('No products selected') }}</span>
            </div>
            <label class="field" for="receipt-product-search">{{ __('Add product') }}
                <input type="search" id="receipt-product-search" placeholder="{{ __('Name, SKU, or barcode') }}"
                    maxlength="255" autocomplete="off" aria-controls="receipt-product-results">
            </label>
            <p class="stock-receipt-message" role="status" data-receipt-search-status></p>
            <ul id="receipt-product-results" class="stock-receipt-results" aria-label="{{ __('Matching products') }}" hidden></ul>
            <p class="stock-receipt-empty" data-receipt-empty>{{ __('Search for a product to enter the quantity received.') }}</p>
            <ul class="stock-receipt-lines" data-receipt-lines></ul>
        </section>

        <section class="panel stock-receipt-details" aria-labelledby="receipt-details-title">
            <h2 id="receipt-details-title">{{ __('Delivery note') }}</h2>
            <label class="field" for="receipt-supplier"><span>{{ __('Supplier') }} <small>{{ __('Optional') }}</small></span>
                <select id="receipt-supplier" name="supplier_id">
                    <option value="">{{ __('No supplier selected') }}</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected($restoring && old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field" for="receipt-reference"><span>{{ __('Supplier invoice number') }} <small>{{ __('Optional') }}</small></span>
                <input id="receipt-reference" name="supplier_reference" maxlength="100" value="{{ $oldReference }}">
            </label>
            <label class="field" for="receipt-notes"><span>{{ __('Notes') }} <small>{{ __('Optional') }}</small></span>
                <textarea id="receipt-notes" name="notes" rows="3" maxlength="2000">{{ $oldNotes }}</textarea>
            </label>
        </section>
    </div>
    <div class="stock-receipt-actions">
        <button type="submit" class="button-primary" data-receipt-save disabled>{{ __('Save receipt') }}</button>
    </div>
    <template data-receipt-line>
        <li class="stock-receipt-line">
            <div class="stock-receipt-product">
                <strong data-line-name></strong><small data-line-stock></small>
            </div>
            <input type="hidden" data-line-id>
            <label class="field">{{ __('Quantity received') }}<span class="sr-only" data-line-quantity-label></span>
                <input type="number" inputmode="numeric" required min="1" max="1000000" data-line-quantity>
            </label>
            <label class="field"><span>{{ __('Unit Cost (Rp)') }} <small>{{ __('Optional') }}</small><span class="sr-only" data-line-cost-label></span></span>
                <input type="number" inputmode="decimal" min="0" max="999999999999.99" step="0.01" data-line-cost>
            </label>
            <button type="button" class="button-secondary" data-line-remove><x-icon name="trash-can" /><span class="sr-only">{{ __('Remove') }}</span></button>
        </li>
    </template>
    <script type="application/json" data-receipt-data>{!! json_encode([
        'products' => $products,
        'oldLines' => $restoring ? array_values(array_slice((array) old('items', []), 0, 50)) : null,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</form>
@endsection
