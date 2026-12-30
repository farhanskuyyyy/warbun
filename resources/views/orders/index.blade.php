@extends('layouts.app')
@section('title', __('Online Orders'))
@section('header', __('Online Orders'))
@section('heading-actions')
    <a class="button-primary record-heading-action" href="{{ route('orders.monitor') }}">{{ __('Order monitoring') }}</a>
@endsection

@section('content')
<div class="record-register">
    <form method="GET" class="record-filters">
        @php($tableSearch = request('table_search', ''))
        <input type="hidden" name="table_search" value="{{ $tableSearch }}" data-preserve-table-search @disabled($tableSearch === '')>
        <label class="field">
            {{ __('Status') }}
            <select name="status">
                <option value="">{{ __('All') }}</option>
                @foreach(['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('status.'.$status) }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">
            {{ __('Payment') }}
            <select name="payment_status">
                <option value="">{{ __('All') }}</option>
                @foreach(['pending', 'paid'] as $status)
                    <option value="{{ $status }}" @selected(request('payment_status') === $status)>{{ __('status.'.$status) }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="button-secondary">{{ __('Filter') }}</button>
    </form>

    <div class="record-table-frame">
        <x-cms-table :records="$orders" aria-label="{{ __('Online Orders') }}" class="record-table orders-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Order #') }}</th>
                    <th scope="col">{{ __('Customer') }}</th>
                    <th scope="col" class="record-number">{{ __('Total') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Payment') }}</th>
                    <th scope="col">{{ __('Date') }}</th>
                    <th scope="col" class="record-action-cell" data-dt-order="disable">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr>
                    <td class="record-reference">{{ $order->order_number }}</td>
                    <td>{{ $order->customer->name }}</td>
                    <td class="record-number record-emphasis">{{ \App\Support\Money::format($order->total) }}</td>
                    <td>
                        <x-transaction-status :status="$order->status" />
                    </td>
                    <td>
                        <x-transaction-status :status="$order->payment_status" />
                    </td>
                    <td><time datetime="{{ $order->created_at->toAtomString() }}">{{ $order->created_at->translatedFormat('d M Y H:i') }}</time></td>
                    <td class="record-action-cell">
                        <x-crud-action action="view" :href="route('orders.show', $order)" />
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="record-empty">{{ __('No orders found') }}</td></tr>
                @endforelse
            </tbody>
        </x-cms-table>
    </div>
</div>
@endsection
