@extends('layouts.app')
@section('title', __('New Debt'))
@section('header', __('New Debt Transaction'))

@section('content')
    @if($customers->isEmpty())
        <p class="record-hint">{{ __('No customers are available for a credit transaction.') }}</p>
        <a href="{{ route('debt.index') }}" class="record-link">{{ __('Back to debt transactions') }}</a>
    @else
        <x-record-form :action="route('debt.store')" :back="route('debt.index')" :submit="__('Create Debt')">
            <label class="field">
                {{ __('Customer *') }}
                <select id="field-customer_id" name="customer_id" required @error('customer_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('Select Customer') }}</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                            {{ $customer->name }} · {{ __('Credit Limit') }} {{ \App\Support\Money::format($customer->debtAccount?->credit_limit ?? 0) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="record-fields-pair">
                <label class="field">
                    {{ __('Amount (Rp) *') }}
                    <input id="field-amount" type="number" name="amount" inputmode="decimal" min="0.01" step="0.01" value="{{ old('amount') }}" required @error('amount') aria-invalid="true" @enderror>
                </label>
                <label class="field">
                    {{ __('Due Date *') }}
                    <input id="field-due_date" type="date" name="due_date" min="{{ today()->toDateString() }}" value="{{ old('due_date') }}" required @error('due_date') aria-invalid="true" @enderror>
                </label>
            </div>
            <label class="field">
                {{ __('Description *') }}
                <textarea id="field-description" name="description" rows="3" maxlength="255" required @error('description') aria-invalid="true" @enderror>{{ old('description') }}</textarea>
            </label>
        </x-record-form>
    @endif
@endsection
