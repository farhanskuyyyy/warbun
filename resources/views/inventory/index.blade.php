@extends('layouts.app')

@section('title', __('Inventory'))
@section('header', __('Inventory Management'))

@section('content')
<div class="space-y-4">
    <nav class="inventory-stock-filters" aria-label="{{ __('Filter stock by status') }}">
        @foreach([
            'all' => [__('All products'), $stockProducts->count()],
            'restock' => [__('Needs restock'), $lowStockCount],
            'out' => [__('Out of stock'), $outOfStockCount],
        ] as $status => [$label, $count])
            <a href="{{ route('inventory.index', $status === 'all' ? [] : ['stock_status' => $status]) }}#stock-summary"
                @if($stockStatus === $status) aria-current="page" @endif>
                <span>{{ $label }}</span>
                <strong>{{ $count }}</strong>
            </a>
        @endforeach
    </nav>

    <div class="record-toolbar">
        <div class="record-toolbar-actions">
            @can('inventory.stock-in')
                <a href="{{ route('inventory.receipts.create') }}" class="button-primary"><x-icon name="boxes-stacked" />{{ __('Receive stock') }}</a>
                <button type="button" data-inventory-stock-in class="button-secondary" aria-haspopup="dialog" aria-controls="stockInModal">{{ __('+ Stock In') }}</button>
            @endcan
            @can('inventory.stock-out')
                <button type="button" data-open-named-modal="inventory-stock-out" aria-haspopup="dialog" aria-controls="stockOutModal" class="button-secondary">{{ __('- Stock Out') }}</button>
            @endcan
            @can('inventory.adjust')
                <button type="button" data-open-named-modal="inventory-adjust" aria-haspopup="dialog" aria-controls="adjustModal" class="button-secondary">{{ __('Adjust Stock') }}</button>
            @endcan
        </div>
    </div>

    <section id="stock-summary" class="record-section inventory-stock-summary" aria-labelledby="stock-summary-title">
        <h2 id="stock-summary-title">{{ match($stockStatus) { 'restock' => __('Needs restock'), 'out' => __('Out of stock'), default => __('Stock Summary') } }}</h2>
        <div class="record-table-frame">
            <x-cms-table aria-labelledby="stock-summary-title" class="record-table text-sm">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Product') }}</th>
                        <th scope="col">{{ __('Supplier') }}</th>
                        <th scope="col" class="record-number">{{ __('Min Stock') }}</th>
                        <th scope="col" class="record-number">{{ __('Current Stock') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                        @can('inventory.stock-in')
                            <th scope="col" class="record-action-cell" data-dt-order="disable">{{ __('Actions') }}</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse($stockSummary as $product)
                        <tr data-stock-product="{{ $product->id }}">
                            <td><strong class="record-name">{{ $product->name }}</strong><div class="record-reference">{{ $product->sku }}</div></td>
                            <td>{{ $product->supplier?->name ?? __('No supplier assigned') }}</td>
                            <td class="record-number">{{ $product->minimum_stock }}</td>
                            <td class="record-number record-emphasis">{{ $product->current_stock }}</td>
                            <td>
                                @if($product->current_stock <= 0)
                                    <span class="record-status record-status--negative">{{ __('Out of stock') }}</span>
                                @elseif($product->current_stock <= $product->minimum_stock)
                                    <span class="record-status">{{ __('Low Stock') }}</span>
                                @else
                                    <span class="record-status record-status--active">{{ __('In Stock') }}</span>
                                @endif
                            </td>
                            @can('inventory.stock-in')
                                <td class="record-action-cell">
                                    <button type="button" class="table-action" data-inventory-stock-in="{{ $product->id }}" aria-haspopup="dialog"
                                        aria-controls="stockInModal" aria-label="{{ __('Receive stock for :product', ['product' => $product->name]) }}">
                                        <x-icon name="box" />{{ __('Stock In') }}
                                    </button>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->can('inventory.stock-in') ? 6 : 5 }}" class="record-empty">
                            {{ match($stockStatus) { 'restock' => __('No products need restocking.'), 'out' => __('No products are out of stock.'), default => __('No products found') } }}
                        </td></tr>
                    @endforelse
                </tbody>
            </x-cms-table>
        </div>
    </section>

    <!-- Transaction History -->
    <div class="bg-white rounded-xl border border-gray-100 overflow-x-auto">
        <div class="px-4 py-3 border-b border-gray-200">
            <h3 class="font-semibold text-gray-800">{{ __('Transaction History') }}</h3>
        </div>
        <x-cms-table :records="$transactions" aria-label="{{ __('Stock transactions') }}" class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Reference') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Product') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Type') }}</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">{{ __('Qty') }}</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">{{ __('Stock') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Reason') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('By') }}</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-600">{{ __('Date') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $txn)
                <tr class="border-t border-gray-100">
                    <td class="px-4 py-3 font-mono text-xs">
                        {{ $txn->reference_number }}
                        @if($txn->source_type === 'receipt' && $txn->source_id)
                            <div class="record-reference">
                                @can('inventory.stock-in')
                                    <a class="record-link" href="{{ route('inventory.receipts.show', $txn->source_id) }}">{{ __('Receipt #:number', ['number' => $txn->source_id]) }}</a>
                                @else
                                    {{ __('Receipt #:number', ['number' => $txn->source_id]) }}
                                @endcan
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $txn->product->name }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full {{ match($txn->type) { 'stock_in' => 'bg-green-100 text-green-700', 'stock_out' => 'bg-orange-100 text-orange-700', 'adjustment' => 'bg-blue-100 text-blue-700', default => 'bg-gray-100 text-gray-700' } }}">
                            {{ __('status.'.$txn->type) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right {{ $txn->quantity > 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $txn->quantity > 0 ? '+' : '' }}{{ $txn->quantity }}
                    </td>
                    <td class="px-4 py-3 text-right">{{ $txn->previous_stock }} → {{ $txn->new_stock }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $txn->reason }}</td>
                    <td class="px-4 py-3">{{ $txn->user->name }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $txn->created_at->translatedFormat('d M Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('No transactions found') }}</td></tr>
                @endforelse
            </tbody>
        </x-cms-table>
    </div>
</div>

@foreach([
    'stock-in' => ['stockInModal', 'Stock In', 'quantity', 'Quantity *', 'e.g., Purchase, Return', 'inventory.stock-in'],
    'stock-out' => ['stockOutModal', 'Stock Out', 'quantity', 'Quantity *', 'e.g., Damaged, Expired', 'inventory.stock-out'],
    'adjust' => ['adjustModal', 'Adjust Stock', 'new_quantity', 'New Quantity *', 'e.g., Stock opname, Correction', 'inventory.adjust'],
] as $operation => [$modalId, $title, $quantityField, $quantityLabel, $reasonHint, $permission])
    @can($permission)
        @php
            $restoring = old('inventory_form') === $operation && $errors->any();
            $availableProducts = $operation === 'stock-out' ? $stockProducts->where('current_stock', '>', 0) : $stockProducts;
        @endphp
        <dialog id="{{ $modalId }}" class="warbun-dialog form-dialog inventory-dialog" aria-labelledby="{{ $modalId }}-title"
            @if($operation === 'stock-in')
                @if($restoring) data-restore-stock-in @endif
            @else
                data-modal-name="inventory-{{ $operation }}"
                @if($restoring) data-initial-open @endif
            @endif>
            <x-dialog-heading :title="__($title)" :title-id="$modalId.'-title'" />
            <form action="{{ route($permission) }}" method="POST">
                @csrf
                <input type="hidden" name="inventory_form" value="{{ $operation }}">
                <div class="dialog-content record-form-fields">
                    @if($restoring)
                        <ul class="record-negative" role="alert" @if($operation === 'stock-in') data-stock-in-errors @endif>
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    @endif
                    <label class="field" for="{{ $modalId }}-product_id">{{ __('Product *') }}
                        <select id="{{ $modalId }}-product_id" name="product_id" required autofocus>
                            <option value="">{{ __('Select Product') }}</option>
                            @foreach($availableProducts as $product)
                                <option value="{{ $product->id }}" @selected($restoring && old('product_id') == $product->id)>
                                    {{ $product->name }} ({{ $product->sku }})@if($operation !== 'stock-in') · {{ $product->current_stock }}@endif
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <div @class(['record-fields-pair' => $operation === 'stock-in'])>
                        <label class="field" for="{{ $modalId }}-{{ $quantityField }}">{{ __($quantityLabel) }}
                            <input id="{{ $modalId }}-{{ $quantityField }}" type="number" name="{{ $quantityField }}"
                                min="{{ $operation === 'adjust' ? 0 : 1 }}" max="1000000" inputmode="numeric" required
                                value="{{ $restoring ? old($quantityField) : '' }}">
                        </label>
                        @if($operation === 'stock-in')
                            <label class="field" for="{{ $modalId }}-unit_cost">{{ __('Unit Cost (Rp)') }}
                                <input id="{{ $modalId }}-unit_cost" type="number" name="unit_cost" min="0" step="0.01"
                                    inputmode="decimal" value="{{ $restoring ? old('unit_cost') : '' }}">
                            </label>
                        @endif
                    </div>
                    <label class="field" for="{{ $modalId }}-reason">{{ __('Reason *') }}
                        <input id="{{ $modalId }}-reason" name="reason" required maxlength="255" placeholder="{{ __($reasonHint) }}"
                            value="{{ $restoring ? old('reason') : '' }}">
                    </label>
                    <label class="field" for="{{ $modalId }}-notes">{{ __('Notes') }}
                        <textarea id="{{ $modalId }}-notes" name="notes" rows="2" maxlength="2000">{{ $restoring ? old('notes') : '' }}</textarea>
                    </label>
                </div>
                <footer class="dialog-actions">
                    <button type="button" class="button-secondary" data-dialog-close>{{ __('Cancel') }}</button>
                    <button type="submit" class="button-primary">{{ __($title) }}</button>
                </footer>
            </form>
        </dialog>
    @endcan
@endforeach

@endsection
