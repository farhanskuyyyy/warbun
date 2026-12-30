@extends('layouts.app')
@section('title', __('Record a debt payment'))
@section('header', __('Record a debt payment'))

@section('content')
<div class="easy-debt">
    <a class="easy-debt-link" href="{{ route('debt.collect') }}">{{ __('Choose another customer') }}</a>
    <section class="panel easy-debt-selected" aria-labelledby="debt-customer-name">
        <div><h2 id="debt-customer-name">{{ $customer->name }}</h2>@if($customer->phone)<p>{{ $customer->phone }}</p>@endif</div>
        <p>{{ __('Remaining debt') }} <strong>{{ \App\Support\Money::format($balance) }}</strong></p>
    </section>
    <form class="easy-debt-payment" action="{{ route('debt.payment') }}" method="POST">
        @csrf
        <input type="hidden" name="debt_form" value="collect">
        <input type="hidden" name="customer_id" value="{{ $customer->id }}">
        <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <input type="hidden" name="expected_outstanding" value="{{ $balance }}">

        <div class="easy-debt-amount">
            <label class="field" for="collected-amount">{{ __('Amount received (Rp)') }}
                <input id="collected-amount" type="number" name="amount" inputmode="decimal" min="0.01" step="0.01" max="{{ $balance }}" value="{{ old('amount') }}" required @error('amount') aria-invalid="true" @enderror>
            </label>
            <button type="button" class="button-secondary" data-fill-debt-balance="{{ $balance }}" hidden>{{ __('Fill in full amount') }}</button>
        </div>

        <fieldset class="easy-debt-methods" @unless($canTakeCash) aria-describedby="easy-debt-shift-help" @endunless>
            <legend>{{ __('Payment Method') }}</legend>
            <div class="easy-debt-choices">
                @foreach(['cash', 'transfer', 'qr', 'ewallet', 'other'] as $method)
                    <label>
                        <input type="radio" name="payment_method" value="{{ $method }}" @disabled($method === 'cash' && !$canTakeCash) @checked(old('payment_method') === $method && ($method !== 'cash' || $canTakeCash)) required>
                        {{ __('status.'.$method) }}
                    </label>
                @endforeach
            </div>
            @unless($canTakeCash)
                <p id="easy-debt-shift-help">{{ __('Open a cashier shift to take cash payments.') }} @can('pos.access')<a href="{{ route('pos.index') }}">{{ __('Go to cashier') }}</a>@endcan</p>
            @endunless
        </fieldset>

        <button class="button-primary easy-debt-save" type="submit">{{ __('Save payment') }}</button>
    </form>
</div>
@endsection
