@extends('layouts.app')
@section('title', __('Order monitoring'))
@section('header', __('Order monitoring'))
@section('heading-actions')
    <div class="monitor-refresh-actions">
        <p class="monitor-arrivals" role="status" data-monitor-arrivals="{{ route('orders.arrivals') }}" data-monitor-seen="{{ json_encode($seenOrders) }}"
           data-monitor-single="{{ __('One new order') }}" data-monitor-plural="{{ __(':count new orders') }}"></p>
        <a id="monitor-refresh" class="button-secondary monitor-refresh" href="{{ route('orders.monitor', request()->only('status', 'search', 'page')) }}">{{ __('Refresh queue') }}</a>
    </div>
@endsection
@section('content')
<form method="GET" role="search" class="monitor-filters panel" data-workspace-live-filter>
    <button type="submit" name="status" value="{{ $status }}" data-monitor-search-submit hidden>{{ __('Search') }}</button>
    <fieldset class="monitor-status-filter">
        <legend>{{ __('Status') }}</legend>
        <div class="monitor-status-options">
            @php
                $statusCounts = ['active' => array_sum($counts)] + $counts + ['completed' => null, 'cancelled' => null, 'refunded' => null];
            @endphp
            @foreach($statusCounts as $stage => $count)
                <button id="monitor-status-{{ $stage }}" type="submit" name="status" value="{{ $stage }}" class="monitor-status-option" aria-pressed="{{ $status === $stage ? 'true' : 'false' }}">
                    {{ $stage === 'active' ? __('Active queue') : __('status.'.$stage) }}@if($count !== null) <span class="monitor-status-count">({{ $count }})</span>@endif
                </button>
            @endforeach
        </div>
    </fieldset>
    <label class="field">{{ __('Find customer or reference') }}<input id="monitor-search" name="search" type="search" enterkeyhint="search" value="{{ $search }}" maxlength="100"></label>
</form>

<p class="sr-only" role="status" data-monitor-loading="{{ __('Loading orders…') }}"></p>
<div data-monitor-skeleton>
<div data-skeleton-content>
@if($entries->isNotEmpty())
    <section class="monitor-queue panel" aria-label="{{ __('Order queue') }}">
        <div class="monitor-queue-head">
            <strong>{{ __('Orders') }}</strong>
            <span>{{ __('Payment Status') }}</span>
            <span>{{ __('Actions') }}</span>
        </div>
        @foreach($entries as $entry)
            @php
                $isOnline = $entry->source === 'online';
                $record = $isOnline ? $orders[$entry->id] : $sales[$entry->id];
                $stage = $entry->stage;
                $next = ['pending' => 'confirmed', 'confirmed' => 'preparing', 'preparing' => 'ready', 'ready' => 'completed'][$stage] ?? null;
                $permission = $next === 'confirmed' ? 'orders.confirm' : ($next === 'completed' ? 'orders.complete' : 'orders.update');
                $awaitingPayment = $isOnline && $next === 'completed' && $record->payment_status !== 'paid';
                $canAdvance = $next && !$awaitingPayment && auth()->user()->can('orders.update') && auth()->user()->can($permission);
                $actions = ['confirmed' => 'Confirm order', 'preparing' => 'Start preparing', 'ready' => 'Mark ready', 'completed' => 'Mark completed'];
                $rowId = "monitor-{$entry->source}-{$record->id}";
                $delivery = $record->fulfillment_type === 'delivery';
                $firstItem = $record->items->first();
            @endphp
            <article id="{{ $rowId }}" tabindex="-1" class="monitor-order" data-monitor-source="{{ $entry->source }}" data-monitor-id="{{ $record->id }}">
                <div class="monitor-order-info">
                    <div class="monitor-order-title">
                        <h2>{{ $record->customer?->name ?? __('Customer unavailable') }}</h2>
                        <x-transaction-status :status="$stage" />
                    </div>
                    <p class="monitor-order-meta">
                        <span><x-icon :name="$delivery ? 'truck' : 'bag-shopping'" />{{ $delivery ? __('Delivery') : __('Pickup') }}</span>
                        <span>{{ $isOnline ? __('Online order') : __('Cashier delivery') }}</span>
                        <time datetime="{{ $record->created_at->toAtomString() }}">{{ $record->created_at->translatedFormat('d M · H:i') }}</time>
                    </p>
                    @if($firstItem)
                        <p class="monitor-item-preview">
                            {{ $firstItem->quantity }} × {{ ($isOnline ? $firstItem->product_name : null) ?? $firstItem->product?->name ?? __('Unavailable product') }}
                            @if($record->items->count() > 1)
                                <span>{{ __('+ :count more items', ['count' => $record->items->count() - 1]) }}</span>
                            @endif
                        </p>
                    @endif
                </div>

                <div class="monitor-payment">
                    <span class="monitor-payment-label">{{ __('Payment') }}</span>
                    <strong>{{ \App\Support\Money::format($record->total) }}</strong>
                    @if($isOnline)
                        <x-transaction-status :status="$record->payment_status" />
                    @elseif($record->status === 'refunded')
                        <x-transaction-status status="refunded" />
                    @elseif($record->debt_amount > 0)
                        <x-transaction-status status="debt" :label="__('Debt remaining').': '.\App\Support\Money::format($record->debt_amount)" />
                    @else
                        <x-transaction-status status="paid" />
                    @endif
                </div>

                <div class="monitor-actions">
                    @if($canAdvance)
                        <form method="POST" action="{{ $isOnline ? route('orders.update-status', $record) : route('orders.delivery-status', $record) }}" data-workspace-return="{{ $rowId }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="{{ $next }}">
                            <button class="button-primary" data-workspace-next>{{ __($actions[$next]) }}</button>
                        </form>
                    @elseif($awaitingPayment)
                        @can('payments.create')
                            <a class="button-primary" data-workspace-next href="{{ route('orders.show', $record) }}#order-payment">{{ __('Record Payment') }}</a>
                        @else
                            <p class="monitor-notice">{{ __('Record payment before completing this order.') }}</p>
                        @endcan
                    @elseif($stage === 'pending')
                        <p class="monitor-notice">{{ __('Waiting for the person in charge to confirm the order.') }}</p>
                    @elseif($stage === 'ready')
                        <p class="monitor-notice">{{ __('Waiting for the person in charge to complete the order.') }}</p>
                    @endif
                </div>

                <details id="{{ $rowId }}-details" class="monitor-disclosure" data-workspace-disclosure>
                    <summary>{{ __('Order details') }} <x-icon name="chevron-down" /></summary>
                    <div class="monitor-detail-body">
                        <div>
                            <strong>{{ __('Items') }} · {{ $record->items->sum('quantity') }}</strong>
                            <ul class="monitor-item-list">
                                @foreach($record->items as $item)
                                    <li>
                                        {{ $item->quantity }} × {{ ($isOnline ? $item->product_name : null) ?? $item->product?->name ?? __('Unavailable product') }}
                                        <x-product-location :product="$item->product" />
                                        @if($isOnline)
                                            <x-order-item-configuration :configuration="$item->configuration" show-sku />
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            @if($record->notes)<p class="monitor-notes">{{ $record->notes }}</p>@endif
                        </div>
                        <div class="monitor-order-contact">
                            <p><strong>{{ $delivery ? __('Delivery address') : __('Pickup') }}</strong></p>
                            <p>{{ $record->shipping_address ?: __('Collect at the store') }}</p>
                            <x-delivery-map-link :latitude="$record->shipping_latitude" :longitude="$record->shipping_longitude" />
                            @if($record->customer?->phone)<p>{{ $record->customer->phone }}</p>@endif
                            <p class="monitor-reference">
                                {{ $isOnline ? $record->order_number : $record->sale_number }}<br>
                                {{ $record->created_at->translatedFormat('d M Y · H:i') }}
                            </p>
                            @if($isOnline)
                                <a class="monitor-record-link" href="{{ route('orders.show', $record) }}">{{ __('Open order') }} ↗</a>
                            @else
                                @can('sales.view')
                                    @if($record->user_id === auth()->id() || auth()->user()->can('reports.staff'))
                                        <a class="monitor-record-link" href="{{ route('pos.receipt', $record) }}" target="_blank" rel="noopener">{{ __('Receipt') }} ↗</a>
                                    @endif
                                @endcan
                            @endif
                        </div>
                    </div>
                </details>
            </article>
        @endforeach
    </section>
@else
    <div class="panel monitor-empty ui-state">
        <h2>{{ $status === 'active' && $search === '' ? __('No active orders') : __('No orders match the filter') }}</h2>
        <p>{{ $status === 'active' && $search === '' ? __('New orders will appear in the queue after it is refreshed.') : __('Choose another status or clear your search.') }}</p>
        @if($status !== 'active' || $search !== '')
            <a class="button-secondary" href="{{ route('orders.monitor') }}">{{ __('Show active orders') }}</a>
        @endif
    </div>
@endif
<div class="mt-6">{{ $entries->links() }}</div>
</div>
</div>
@endsection
