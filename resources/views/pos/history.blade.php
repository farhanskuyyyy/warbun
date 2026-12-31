@extends('layouts.app')
@section('title', __('Sales History'))
@section('header', __('Sales History'))

@section('content')
<div class="record-table-frame sales-history-frame">
    <form action="{{ route('pos.history') }}" method="GET" class="record-filters" data-cms-table-filters>
        @php($tableSearch = request('table_search', ''))
        <input type="hidden" name="table_search" value="{{ $tableSearch }}" data-preserve-table-search @disabled($tableSearch === '')>
        <label class="field">
            {{ __('From date') }}
            <input type="date" name="date_from" value="{{ request('date_from') }}">
        </label>
        <label class="field">
            {{ __('To date') }}
            <input type="date" name="date_to" value="{{ request('date_to') }}">
        </label>
        <button type="submit" class="button-secondary">{{ __('Filter') }}</button>
    </form>

    <x-cms-table :records="$sales" class="record-table sales-history-table" aria-label="{{ __('Sales History') }}">
        <thead>
            <tr>
                <th scope="col">{{ __('Sale #') }}</th>
                <th scope="col">{{ __('Customer') }}</th>
                <th scope="col">{{ __('Cashier') }}</th>
                <th scope="col" class="record-number">{{ __('Total') }}</th>
                <th scope="col">{{ __('Payment') }}</th>
                <th scope="col">{{ __('Status') }}</th>
                <th scope="col">{{ __('Date') }}</th>
                <th scope="col" class="record-action-cell" data-dt-order="disable">{{ __('Action') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sales as $sale)
                @php($paymentStatus = $sale->status === 'refunded' ? 'refunded' : ($sale->debt_amount > 0 ? 'debt' : 'paid'))
                <tr>
                    <td class="record-reference">{{ $sale->sale_number }}</td>
                    <td>{{ $sale->customer?->name ?? '—' }}</td>
                    <td>{{ $sale->user->name }}</td>
                    <td class="record-number record-emphasis">{{ \App\Support\Money::format($sale->total) }}</td>
                    <td>
                        <span class="sales-history-payment">
                            @if($sale->payment_method !== $paymentStatus)<span>{{ __('status.'.$sale->payment_method) }}</span>@endif
                            <x-transaction-status :status="$paymentStatus" />
                        </span>
                    </td>
                    <td><x-transaction-status :status="$sale->status" /></td>
                    <td><time datetime="{{ $sale->created_at->toAtomString() }}">{{ $sale->created_at->translatedFormat('d M Y H:i') }}</time></td>
                    <td class="record-action-cell">
                        <a class="table-action" href="{{ route('pos.receipt', $sale) }}"><x-icon name="receipt" />{{ __('Receipt') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="record-empty">{{ __('No sales found') }}</td></tr>
            @endforelse
        </tbody>
    </x-cms-table>
</div>
@endsection
