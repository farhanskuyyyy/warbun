@extends('layouts.app')
@section('title', __('Cashier Shifts'))
@section('header', __('Cashier Shifts'))
@section('content')
<div class="panel overflow-x-auto">
    <x-cms-table :records="$shifts" class="w-full">
        <thead>
            <tr>
                <th>{{ __('Staff') }}</th>
                <th>{{ __('Opened') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ __('Expected cash') }}</th>
                <th>{{ __('Actual cash') }}</th>
                <th>{{ __('Variance') }}</th>
                <th data-dt-order="disable">{{ __('Notes') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shifts as $shift)
                <tr>
                    <td>{{ $shift->user->name }}</td>
                    <td>{{ $shift->opened_at->translatedFormat('d M Y H:i') }}</td>
                    <td>{{ __('status.'.$shift->status) }}</td>
                    <td>{{ $shift->expected_cash !== null ? \App\Support\Money::format($shift->expected_cash) : '—' }}</td>
                    <td>{{ $shift->closing_cash !== null ? \App\Support\Money::format($shift->closing_cash) : '—' }}</td>
                    <td>{{ $shift->cash_variance !== null ? \App\Support\Money::format($shift->cash_variance) : '—' }}</td>
                    <td class="shift-history-note">{{ $shift->notes ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('No transactions yet') }}</td></tr>
            @endforelse
        </tbody>
    </x-cms-table>
</div>
@endsection
