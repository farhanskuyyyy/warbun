@extends('layouts.app')
@section('title', request()->routeIs('debt.dashboard') ? __('Debt dashboard') : __('Debt Management'))
@section('header', request()->routeIs('debt.dashboard') ? __('Debt dashboard') : __('Debt / Accounts Receivable'))

@section('content')
@php($isOverview = request()->routeIs('debt.dashboard'))

<div class="record-register">
    @if($isOverview)
        <dl class="debt-balances">
            <div><dt>{{ __('Total Outstanding') }}</dt><dd>{{ \App\Support\Money::format($totalOutstanding) }}</dd></div>
            <div><dt>{{ __('Overdue') }}</dt><dd @class(['record-negative' => $totalOverdue > 0])>{{ \App\Support\Money::format($totalOverdue) }}</dd></div>
            <div><dt>{{ __('Customers with Debt') }}</dt><dd>{{ $customersWithDebt }}</dd></div>
        </dl>
    @endif

    <div class="record-toolbar">
        <a class="record-link" href="{{ route($isOverview ? 'debt.index' : 'debt.dashboard') }}">{{ $isOverview ? __('Debt Transactions') : __('Debt dashboard') }}</a>
        <div class="record-toolbar-actions">
            @if($payableCustomers->isNotEmpty())
                @can('debt.pay')
                    <button type="button" class="button-secondary" aria-haspopup="dialog" aria-controls="paymentModal" data-open-named-modal="debt-payment">{{ __('Record Payment') }}</button>
                @endcan
            @endif
            <a class="button-primary" href="{{ route('debt.create') }}">{{ __('New Debt') }}</a>
        </div>
    </div>

    <section class="record-section" aria-labelledby="debt-transactions">
        <h2 id="debt-transactions">{{ __('Debt Transactions') }}</h2>
        <form method="GET" action="{{ route($isOverview ? 'debt.dashboard' : 'debt.index') }}" class="record-filters debt-filters">
            @php($tableSearch = request('table_search', ''))
            <input type="hidden" name="table_search" value="{{ $tableSearch }}" data-preserve-table-search @disabled($tableSearch === '')>
            <label class="field">
                {{ __('Status') }}
                <select name="status">
                    <option value="">{{ __('All Status') }}</option>
                    @foreach(['pending', 'paid', 'overdue'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('status.'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                {{ __('From date') }}
                <input type="date" name="date_from" value="{{ request('date_from') }}">
            </label>
            <label class="field">
                {{ __('To date') }}
                <input type="date" name="date_to" value="{{ request('date_to') }}">
            </label>
            <button type="submit" class="button-secondary">{{ __('Filter') }}</button>
            @if(request()->filled('status') || request()->filled('date_from') || request()->filled('date_to') || request()->filled('customer_id'))
                <a class="record-link" href="{{ route($isOverview ? 'debt.dashboard' : 'debt.index') }}">{{ __('Reset filters') }}</a>
            @endif
        </form>
        <div class="record-table-frame">
            <x-cms-table :records="$transactions" class="record-table debt-ledger" aria-labelledby="debt-transactions">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Ref') }}</th>
                        <th scope="col">{{ __('Customer') }}</th>
                        <th scope="col">{{ __('Type') }}</th>
                        <th scope="col" class="record-number">{{ __('Debit') }}</th>
                        <th scope="col" class="record-number">{{ __('Credit') }}</th>
                        <th scope="col" class="record-number">{{ __('Balance') }}</th>
                        <th scope="col">{{ __('Due') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                        <th scope="col">{{ __('Date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        @php($status = $transaction->status)
                        <tr>
                            <td class="record-reference">{{ $transaction->reference_number }}</td>
                            <td class="record-name">{{ $transaction->customer->name }}</td>
                            <td>{{ __('status.'.$transaction->type) }}</td>
                            <td class="record-number">{{ $transaction->debit_amount > 0 ? \App\Support\Money::format($transaction->debit_amount) : '—' }}</td>
                            <td class="record-number">{{ $transaction->credit_amount > 0 ? \App\Support\Money::format($transaction->credit_amount) : '—' }}</td>
                            <td class="record-number record-emphasis">{{ \App\Support\Money::format($transaction->balance_after) }}</td>
                            <td>
                                {{ $transaction->due_date?->translatedFormat('d M Y') ?? '—' }}
                                @if($transaction->isOverdue())
                                    <small class="debt-overdue record-negative">{{ __('status.overdue') }}</small>
                                @endif
                            </td>
                            <td><x-record-status :label="__('status.'.$status)" :tone="match($status) { 'paid' => 'active', 'overdue' => 'negative', default => 'muted' }" /></td>
                            <td>{{ $transaction->created_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="record-empty">{{ __('No debt transactions found') }}</td></tr>
                    @endforelse
                </tbody>
            </x-cms-table>
        </div>
    </section>

    @if($payableCustomers->isNotEmpty())
        @can('debt.pay')
            @include('debt.payment-form')
        @endcan
        @canany(['debt.adjust', 'debt.write-off'])
            @include('debt.correction-form')
        @endcanany
    @endif
</div>
@endsection
