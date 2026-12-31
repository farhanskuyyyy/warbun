@extends('layouts.app')
@section('title', __('Dashboard'))
@section('header')
    <span class="workspace-full-only">{{ __('Business overview') }}</span>
    <span class="workspace-simple-only">{{ __('Daily tasks') }}</span>
@endsection

@section('content')
<div class="workspace-simple-only">
    @include('components.workspace-tasks')
</div>
<div class="workspace-full-only">
    <div class="dashboard-overview">
        <section class="dashboard-today" aria-labelledby="dashboard-today-title">
            <header>
                <h2 id="dashboard-today-title">{{ __('Today at a glance') }}</h2>
                <time datetime="{{ $today->toDateString() }}">{{ $today->translatedFormat('l, d M Y') }}</time>
            </header>
            <dl class="dashboard-today-metrics">
                <div class="dashboard-today-sales">
                    <dt>{{ __('metrics.sales_today') }}</dt>
                    <dd>{{ \App\Support\Money::format($stats['sales_today']) }}</dd>
                </div>
                @foreach(['transactions_today' => 'receipt', 'orders_today' => 'bag-shopping', 'active_shifts' => 'clock'] as $key => $icon)
                    <div>
                        <dt><x-icon :name="$icon" />{{ __($key === 'transactions_today' ? 'Cashier sales today' : 'metrics.'.$key) }}</dt>
                        <dd>{{ $stats[$key] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <div class="dashboard-columns dashboard-priority">
            <section class="panel dashboard-panel" aria-labelledby="dashboard-attention-title">
                <header class="dashboard-panel-heading"><h2 id="dashboard-attention-title">{{ __('Needs attention') }}</h2></header>
                <ul class="dashboard-attention">
                    @foreach([
                        ['bag-shopping', 'metrics.pending_orders', $stats['pending_orders'], 'orders.view', 'orders.index', ['status' => 'pending'], ''],
                        ['boxes-stacked', 'Needs restock', $inventory_alerts['low_stock'], 'inventory.view', 'inventory.index', ['stock_status' => 'restock'], '#stock-summary'],
                        ['file-invoice-dollar', 'metrics.overdue_debt', \App\Support\Money::format($stats['overdue_debt']), 'debt.view', 'debt.dashboard', ['status' => 'overdue'], ''],
                        ['credit-card', 'metrics.failed_payments', $stats['failed_payments'], 'payments.view', 'payments.index', ['status' => 'failed'], ''],
                    ] as [$icon, $label, $value, $permission, $destination, $parameters, $anchor])
                        <li>
                            <span class="dashboard-attention-icon"><x-icon :name="$icon" /></span>
                            <div>
                                @can($permission)
                                    <a class="record-link" href="{{ route($destination, $parameters).$anchor }}" @if($destination === 'inventory.index') aria-label="{{ __('View restock list') }}" @endif>{{ __($label) }}</a>
                                @else
                                    <span>{{ __($label) }}</span>
                                @endcan
                                @if($destination === 'inventory.index')<small>{{ __('Out of stock') }} · {{ $inventory_alerts['out_of_stock'] }}</small>@endif
                            </div>
                            <strong>{{ $value }}</strong>
                        </li>
                    @endforeach
                </ul>
            </section>

            @can('reports.sales')
            <section class="panel dashboard-panel" aria-labelledby="dashboard-sales-trend">
                <header class="dashboard-panel-heading">
                    <div>
                        <h2 id="dashboard-sales-trend">{{ __('Net sales by day') }}</h2>
                        <p>{{ $weekStart->translatedFormat('d M') }} – {{ $today->translatedFormat('d M Y') }}</p>
                    </div>
                    <a class="record-link" href="{{ route('reports.sales', ['date_from' => $weekStart->toDateString(), 'date_to' => $today->toDateString()]) }}">{{ __('Sales report') }}</a>
                </header>
                <ol @class(['dashboard-trend', 'dashboard-trend-signed' => $chartHasNegativeDays]) aria-label="{{ __('Last seven days') }}">
                    @foreach($dailySales as $day)
                        <li @class(['dashboard-trend-today' => $day['date']->isSameDay($today)])>
                            <time datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->translatedFormat('d M') }}</time>
                            <span class="dashboard-trend-track" aria-hidden="true">
                                <span @class(['dashboard-trend-negative' => $day['negative']]) style="--bar-width:{{ $day['magnitude'] ? max(1, intdiv($day['magnitude'] * 100, $chartScale)) : 0 }}%"></span>
                            </span>
                            <strong>{{ \App\Support\Money::format($day['total']) }}</strong>
                        </li>
                    @endforeach
                </ol>
            </section>
            @endcan
        </div>

        <div class="dashboard-columns">
            <section class="panel dashboard-panel dashboard-recent" aria-labelledby="dashboard-recent-title">
                <header class="dashboard-panel-heading">
                    <h2 id="dashboard-recent-title">{{ __('Recent sales') }}</h2>
                    @can('sales.view')<a class="record-link" href="{{ route('pos.history') }}">{{ __('Sales History') }}</a>@endcan
                </header>
                <x-cms-table class="record-table" aria-labelledby="dashboard-recent-title">
                    <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Staff') }}</th><th class="record-number">{{ __('Total') }}</th></tr></thead>
                    <tbody>
                        @forelse($recent_sales as $sale)
                            <tr>
                                <td class="record-reference">@can('sales.view')<a href="{{ route('pos.receipt', $sale) }}">{{ $sale->sale_number }}</a>@else{{ $sale->sale_number }}@endcan</td>
                                <td>{{ $sale->user->name }}</td>
                                <td class="record-number record-emphasis" data-order="{{ $sale->total }}">{{ \App\Support\Money::format($sale->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">{{ __('No transactions yet') }}</td></tr>
                        @endforelse
                    </tbody>
                </x-cms-table>
            </section>

            <section class="panel dashboard-panel" aria-labelledby="dashboard-debt-title">
                <header class="dashboard-panel-heading">
                    <h2 id="dashboard-debt-title">{{ __('Debt dashboard') }}</h2>
                    @can('debt.view')<a class="record-link" href="{{ route('debt.dashboard') }}">{{ __('View details') }}</a>@endcan
                </header>
                <dl class="dashboard-debt">
                    @foreach(['outstanding_debt', 'due_today', 'debt_created_today', 'debt_collected_today'] as $key)
                        <div><dt>{{ __('metrics.'.$key) }}</dt><dd>{{ \App\Support\Money::format($stats[$key]) }}</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
</div>
@endsection
