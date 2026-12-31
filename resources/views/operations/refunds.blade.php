@extends('layouts.app')
@section('title', __('Returns / Refunds'))
@section('header', __('Returns / Refunds'))
@section('content')
@can('sales.refund')
    <form method="POST" action="{{ route('refunds.store') }}" class="panel grid sm:grid-cols-2 gap-3 mb-5"
        @include('components.confirm-action-attributes', ['prompt' => __('Record this return?'), 'actionLabel' => __('Record return')])>
        @csrf
        <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <label class="field">{{ __('Source') }}<select name="source" data-confirm-value="{{ __('Source') }}"><option value="sale">{{ __('Sale') }}</option><option value="order">{{ __('Order') }}</option></select></label>
        <label class="field">{{ __('Transaction ID') }}<input name="source_id" type="number" min="1" data-confirm-value="{{ __('Transaction ID') }}" required></label>
        <label class="field">{{ __('Product ID') }}<input name="items[0][product_id]" type="number" min="1" data-confirm-value="{{ __('Product ID') }}" required></label>
        <label class="field">{{ __('Quantity') }}<input name="items[0][quantity]" type="number" min="1" data-confirm-value="{{ __('Quantity') }}" required></label>
        <label class="field sm:col-span-2">{{ __('Reason') }}<input name="reason" required maxlength="255"></label>
        <button class="button-primary">{{ __('Record return') }}</button>
    </form>
@endcan
<div class="panel overflow-x-auto"><x-cms-table :records="$refunds" class="w-full"><thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Source') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Reason') }}</th></tr></thead><tbody>@forelse($refunds as $r)<tr><td>{{ $r->reference_number }}</td><td>{{ class_basename($r->refundable_type) }} #{{ $r->refundable_id }}</td><td>{{ \App\Support\Money::format($r->amount) }}</td><td>{{ $r->reason }}</td></tr>@empty<tr><td colspan="4">{{ __('No transactions yet') }}</td></tr>@endforelse</tbody></x-cms-table></div>
@endsection
