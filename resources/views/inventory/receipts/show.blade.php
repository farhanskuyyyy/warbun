@extends('layouts.app')

@section('title', __('Stock receipt'))
@section('header', __('Receipt #:number', ['number' => $receipt->id]))
@section('heading-actions')
    <div class="record-heading-action stock-receipt-heading-actions">
        <a class="button-secondary" href="{{ route('inventory.index') }}">{{ __('Back to inventory') }}</a>
        <a class="button-primary" href="{{ route('inventory.receipts.create') }}">{{ __('Receive stock') }}</a>
    </div>
@endsection

@section('content')
<div class="stock-receipt-record" @if($receipt->user_id === auth()->id()) data-stock-receipt-key="{{ $receipt->request_key }}" @endif>
    <dl class="panel stock-receipt-meta">
        <div><dt>{{ __('Date') }}</dt><dd>{{ $receipt->created_at->translatedFormat('d M Y H:i') }}</dd></div>
        <div><dt>{{ __('Recorded by') }}</dt><dd>{{ $receipt->user?->name ?? '—' }}</dd></div>
        <div><dt>{{ __('Supplier') }}</dt><dd>{{ $receipt->supplier_name ?? '—' }}</dd></div>
        <div><dt>{{ __('Supplier invoice number') }}</dt><dd>{{ $receipt->supplier_reference ?? '—' }}</dd></div>
        @if($receipt->notes)<div class="stock-receipt-notes"><dt>{{ __('Notes') }}</dt><dd>{{ $receipt->notes }}</dd></div>@endif
    </dl>

    <section class="record-section" aria-labelledby="receipt-products-title">
        <h2 id="receipt-products-title">{{ __('Products received') }}</h2>
        <div class="record-table-frame">
            <table class="record-table" aria-labelledby="receipt-products-title">
                <thead><tr>
                    <th scope="col">{{ __('Product') }}</th>
                    <th scope="col" class="record-number">{{ __('Quantity received') }}</th>
                    <th scope="col" class="record-number">{{ __('Stock before and after') }}</th>
                    <th scope="col" class="record-number">{{ __('Unit Cost (Rp)') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($receipt->movements as $movement)
                        <tr>
                            <td><strong class="record-name">{{ $movement->product->name }}</strong><div class="record-reference">{{ $movement->product->sku }}</div></td>
                            <td class="record-number record-emphasis">+{{ $movement->quantity }}</td>
                            <td class="record-number">{{ $movement->previous_stock }} → {{ $movement->new_stock }}</td>
                            <td class="record-number">{{ $movement->unit_cost !== null ? \App\Support\Money::format($movement->unit_cost) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="record-empty">{{ __('No transactions found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
