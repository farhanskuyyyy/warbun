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
                <button type="button" data-inventory-stock-in class="button-primary" aria-haspopup="dialog" aria-controls="stockInModal">{{ __('+ Stock In') }}</button>
            @endcan
            @can('inventory.stock-out')
                <button type="button" onclick="document.getElementById('stockOutModal').showModal()" class="button-secondary">{{ __('- Stock Out') }}</button>
            @endcan
            @can('inventory.adjust')
                <button type="button" onclick="document.getElementById('adjustModal').showModal()" class="button-secondary">{{ __('Adjust Stock') }}</button>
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
                                    <button type="button" class="record-link" data-inventory-stock-in="{{ $product->id }}" aria-haspopup="dialog"
                                        aria-controls="stockInModal" aria-label="{{ __('Receive stock for :product', ['product' => $product->name]) }}">{{ __('Stock In') }}</button>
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
                    <td class="px-4 py-3 font-mono text-xs">{{ $txn->reference_number }}</td>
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

<!-- Stock In Modal -->
@can('inventory.stock-in')
@php($restoreStockIn = old('inventory_form') === 'stock-in' && $errors->any())
<dialog id="stockInModal" aria-labelledby="stockInModal-title" class="w-full max-w-md rounded-xl p-0"
    @if($restoreStockIn) data-restore-stock-in @endif>
    <div class="bg-white rounded-xl p-6 w-full max-w-md">
        <h3 id="stockInModal-title" class="text-lg font-semibold mb-4">{{ __('Stock In') }}</h3>
        <form action="{{ route('inventory.stock-in') }}" method="POST">
            @csrf
            <input type="hidden" name="inventory_form" value="stock-in">
            @if($restoreStockIn)
                <ul class="record-negative mb-3" role="alert" data-stock-in-errors>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <div class="space-y-4">
                <div>
                    <label for="stockInModal-product_id" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Product *') }}</label>
                    <select id="stockInModal-product_id" name="product_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="">{{ __('Select Product') }}</option>
                        @foreach($stockProducts as $p)
                            <option value="{{ $p->id }}" @selected($restoreStockIn && old('product_id') == $p->id)>{{ $p->name }} ({{ $p->sku }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="stockInModal-quantity" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Quantity *') }}</label>
                        <input id="stockInModal-quantity" type="number" name="quantity" min="1" required value="{{ $restoreStockIn ? old('quantity') : '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label for="stockInModal-unit_cost" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Unit Cost (Rp)') }}</label>
                        <input id="stockInModal-unit_cost" type="number" name="unit_cost" min="0" step="0.01" value="{{ $restoreStockIn ? old('unit_cost') : '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>
                </div>
                <div>
                    <label for="stockInModal-reason" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Reason *') }}</label>
                    <input id="stockInModal-reason" type="text" name="reason" required class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="{{ __('e.g., Purchase, Return') }}" value="{{ $restoreStockIn ? old('reason') : '' }}">
                </div>
                <div>
                    <label for="stockInModal-notes" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Notes') }}</label>
                    <textarea id="stockInModal-notes" name="notes" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg">{{ $restoreStockIn ? old('notes') : '' }}</textarea>
                </div>
            </div>
            <div class="flex gap-2 mt-6">
                <button type="button" onclick="document.getElementById('stockInModal').close()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg">{{ __('Cancel') }}</button>
                <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg font-medium">{{ __('Submit') }}</button>
            </div>
        </form>
    </div>
</dialog>
@push('scripts')
<script type="module">
    const stockIn = document.getElementById('stockInModal');
    const form = stockIn.querySelector('form');
    const product = form.elements.product_id;

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-inventory-stock-in]');
        if (!button || stockIn.open) return;

        const productId = button.dataset.inventoryStockIn;
        for (const name of ['quantity', 'unit_cost', 'reason', 'notes']) {
            form.elements.namedItem(name).value = '';
        }
        const errors = form.querySelector('[data-stock-in-errors]');
        if (errors) errors.hidden = true;
        product.value = productId || '';
        stockIn.showModal();
        (product.value ? form.elements.quantity : product).focus();
    });

    if (stockIn.hasAttribute('data-restore-stock-in')) {
        stockIn.showModal();
    }
</script>
@endpush
@endcan

<!-- Stock Out Modal -->
<dialog id="stockOutModal" aria-labelledby="stockOutModal-title" class="w-full max-w-md rounded-xl p-0">
    <div class="bg-white rounded-xl p-6 w-full max-w-md">
        <h3 id="stockOutModal-title" class="text-lg font-semibold mb-4">{{ __('Stock Out') }}</h3>
        <form action="{{ route('inventory.stock-out') }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label for="stockOutModal-product_id" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Product *') }}</label>
                    <select id="stockOutModal-product_id" name="product_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="">{{ __('Select Product') }}</option>
                        @foreach($stockProducts->where('current_stock', '>', 0) as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }}) - {{ __('Stock') }}: {{ $p->current_stock }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stockOutModal-quantity" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Quantity *') }}</label>
                    <input id="stockOutModal-quantity" type="number" name="quantity" min="1" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label for="stockOutModal-reason" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Reason *') }}</label>
                    <input id="stockOutModal-reason" type="text" name="reason" required class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="{{ __('e.g., Damaged, Expired') }}">
                </div>
                <div>
                    <label for="stockOutModal-notes" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Notes') }}</label>
                    <textarea id="stockOutModal-notes" name="notes" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg"></textarea>
                </div>
            </div>
            <div class="flex gap-2 mt-6">
                <button type="button" onclick="document.getElementById('stockOutModal').close()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg">{{ __('Cancel') }}</button>
                <button type="submit" class="flex-1 px-4 py-2 bg-orange-500 text-white rounded-lg font-medium">{{ __('Submit') }}</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Adjust Modal -->
<dialog id="adjustModal" aria-labelledby="adjustModal-title" class="w-full max-w-md rounded-xl p-0">
    <div class="bg-white rounded-xl p-6 w-full max-w-md">
        <h3 id="adjustModal-title" class="text-lg font-semibold mb-4">{{ __('Adjust Stock') }}</h3>
        <form action="{{ route('inventory.adjust') }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label for="adjustModal-product_id" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Product *') }}</label>
                    <select id="adjustModal-product_id" name="product_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="">{{ __('Select Product') }}</option>
                        @foreach($stockProducts as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }}) - {{ __('Current') }}: {{ $p->current_stock }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="adjustModal-new_quantity" class="block text-sm font-medium text-gray-700 mb-1">{{ __('New Quantity *') }}</label>
                    <input id="adjustModal-new_quantity" type="number" name="new_quantity" min="0" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label for="adjustModal-reason" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Reason *') }}</label>
                    <input id="adjustModal-reason" type="text" name="reason" required class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="{{ __('e.g., Stock opname, Correction') }}">
                </div>
                <div>
                    <label for="adjustModal-notes" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Notes') }}</label>
                    <textarea id="adjustModal-notes" name="notes" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg"></textarea>
                </div>
            </div>
            <div class="flex gap-2 mt-6">
                <button type="button" onclick="document.getElementById('adjustModal').close()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg">{{ __('Cancel') }}</button>
                <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-medium">{{ __('Submit') }}</button>
            </div>
        </form>
    </div>
</dialog>

@endsection
