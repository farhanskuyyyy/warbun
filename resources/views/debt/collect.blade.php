@extends('layouts.app')
@section('title', __('Record a debt payment'))
@section('header', __('Record a debt payment'))

@section('content')
<div class="easy-debt">
    @if($receipt = session('collected_debt'))
        <section class="easy-debt-receipt" role="status">
            <h2>{{ __('Payment recorded successfully') }}</h2>
            <p>{{ $receipt['customer'] }}</p>
            <dl>
                <div><dt>{{ __('Amount received') }}</dt><dd>{{ \App\Support\Money::format($receipt['amount']) }}</dd></div>
                <div><dt>{{ __('Remaining debt') }}</dt><dd>{{ $receipt['remaining'] > 0 ? \App\Support\Money::format($receipt['remaining']) : __('Paid in full') }}</dd></div>
            </dl>
        </section>
    @endif

    <form class="easy-debt-search" action="{{ route('debt.collect') }}" method="GET">
        <label class="field" for="debt-search">{{ __('Find a customer') }}
            <input type="search" name="q" id="debt-search" placeholder="{{ __('Name or phone number') }}" value="{{ $search }}" maxlength="100">
        </label>
        <button class="button-primary" type="submit">{{ __('Search') }}</button>
    </form>

    @if($customers->isNotEmpty())
        <ul class="easy-debt-list" aria-label="{{ __('Customers with Debt') }}">
            @foreach($customers as $customer)
                @php($due = $customer->first_due ? \Illuminate\Support\Carbon::parse($customer->first_due) : null)
                <li>
                    <a href="{{ route('debt.collect.customer', $customer) }}" class="easy-debt-customer">
                        <span class="easy-debt-person">
                            <strong>{{ $customer->name }}</strong>
                            @if($customer->phone)<span>{{ $customer->phone }}</span>@endif
                            @if($due)
                                <span @class(['record-negative' => $due->lt(today())])>
                                    {{ $due->lt(today()) ? __('Overdue since') : __('Due on') }} <time datetime="{{ $due->toDateString() }}">{{ $due->translatedFormat('d M Y') }}</time>
                                </span>
                            @endif
                        </span>
                        <span class="easy-debt-balance">{{ __('Remaining debt') }} <strong>{{ \App\Support\Money::format($customer->outstanding_balance) }}</strong></span>
                        <span aria-hidden="true">›</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <p class="panel">{{ $search === '' ? __('No customers have an outstanding balance.') : __('No customers match that name or phone number.') }}</p>
    @endif

    @if($customers->hasPages() || $search !== '')
        <div class="easy-debt-links">
            @if($customers->previousPageUrl())<a class="button-secondary" href="{{ $customers->previousPageUrl() }}">{{ __('Previous page') }}</a>@endif
            @if($customers->nextPageUrl())<a class="button-secondary" href="{{ $customers->nextPageUrl() }}">{{ __('Next page') }}</a>@endif
            @if($search !== '')<a class="button-secondary" href="{{ route('debt.collect') }}">{{ __('Clear search') }}</a>@endif
        </div>
    @endif
    @can('debt.view')<a class="easy-debt-link" href="{{ route('debt.index') }}">{{ __('View debt history') }}</a>@endcan
</div>
@endsection
