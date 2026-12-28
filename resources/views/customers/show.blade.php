@extends('layouts.app')
@section('title', __('Customer Details'))
@section('header', $customer->name)

@section('content')
<div class="record-register">
    <div class="record-toolbar">
        <a href="{{ route('customers.index') }}" class="record-link">{{ __('Back to customers') }}</a>
        <x-record-status :label="$customer->is_active ? __('Active') : __('Inactive')" :tone="$customer->is_active ? 'active' : 'muted'" />
        @can('customers.update')
            <a href="{{ route('customers.edit', $customer) }}" class="button-primary">{{ __('Edit Customer') }}</a>
        @endcan
    </div>

    <div class="customer-record-overview">
        <section aria-labelledby="customer-contact">
            <h2 id="customer-contact">{{ __('Contact') }}</h2>
            <dl class="record-facts">
                <div><dt>{{ __('Phone') }}</dt><dd>{{ $customer->phone ?? '—' }}</dd></div>
                <div><dt>{{ __('Email') }}</dt><dd>{{ $customer->email ?? '—' }}</dd></div>
                <div><dt>{{ __('Address') }}</dt><dd>{{ $customer->address ?: '—' }}</dd></div>
            </dl>
        </section>
        <section aria-labelledby="customer-credit">
            <h2 id="customer-credit">{{ __('Debt / Accounts Receivable') }}</h2>
            <dl class="record-facts">
                <div><dt>{{ __('Outstanding Balance') }}</dt><dd class="record-emphasis">{{ \App\Support\Money::format($customer->outstanding_balance) }}</dd></div>
                <div><dt>{{ __('Credit Limit') }}</dt><dd>{{ \App\Support\Money::format($customer->debtAccount?->credit_limit ?? 0) }}</dd></div>
                <div><dt>{{ __('Can Use Debt') }}</dt><dd>{{ $customer->can_use_debt ? __('Yes') : __('No') }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="record-section" aria-labelledby="customer-sales">
        <h2 id="customer-sales">{{ __('Recent Sales') }}</h2>
        <div class="record-table-frame">
            <x-cms-table aria-labelledby="customer-sales" class="record-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Sale #') }}</th>
                        <th scope="col" class="record-number">{{ __('Total') }}</th>
                        <th scope="col">{{ __('Payment') }}</th>
                        <th scope="col">{{ __('Date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSales as $sale)
                        <tr>
                            <td class="record-name record-reference">{{ $sale->sale_number }}</td>
                            <td class="record-number" data-order="{{ $sale->total }}">{{ \App\Support\Money::format($sale->total) }}</td>
                            <td>{{ __('status.'.$sale->payment_method) }}</td>
                            <td data-order="{{ $sale->created_at->timestamp }}">{{ $sale->created_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="record-empty">{{ __('No sales yet') }}</td></tr>
                    @endforelse
                </tbody>
            </x-cms-table>
        </div>
    </section>

    <section class="record-section" aria-labelledby="customer-debt">
        <h2 id="customer-debt">{{ __('Debt History') }}</h2>
        <div class="record-table-frame">
            <x-cms-table aria-labelledby="customer-debt" class="record-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Ref') }}</th>
                        <th scope="col">{{ __('Type') }}</th>
                        <th scope="col" class="record-number">{{ __('Debit') }}</th>
                        <th scope="col" class="record-number">{{ __('Credit') }}</th>
                        <th scope="col" class="record-number">{{ __('Balance') }}</th>
                        <th scope="col">{{ __('Date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($debtTransactions as $transaction)
                        <tr>
                            <td class="record-name record-reference">{{ $transaction->reference_number }}</td>
                            <td>{{ __('status.'.$transaction->type) }}</td>
                            <td class="record-number" data-order="{{ $transaction->debit_amount }}">{{ $transaction->debit_amount > 0 ? \App\Support\Money::format($transaction->debit_amount) : '—' }}</td>
                            <td class="record-number" data-order="{{ $transaction->credit_amount }}">{{ $transaction->credit_amount > 0 ? \App\Support\Money::format($transaction->credit_amount) : '—' }}</td>
                            <td class="record-number record-emphasis" data-order="{{ $transaction->balance_after }}">{{ \App\Support\Money::format($transaction->balance_after) }}</td>
                            <td data-order="{{ $transaction->created_at->timestamp }}">{{ $transaction->created_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="record-empty">{{ __('No debt transactions found') }}</td></tr>
                    @endforelse
                </tbody>
            </x-cms-table>
        </div>
    </section>
</div>
@endsection
