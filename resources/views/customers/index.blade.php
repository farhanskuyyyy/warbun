@extends('layouts.app')
@section('title', __('Customers'))
@section('header', __('Customers'))

@can('customers.create')
    @section('heading-actions')
        <a href="{{ route('customers.create') }}" class="button-primary record-heading-action">{{ __('Add Customer') }}</a>
    @endsection
@endcan

@section('content')
<div class="record-register">
    <div class="record-toolbar">
        <form method="GET" action="{{ route('customers.index') }}" class="record-filters customer-filters">
            @php($tableSearch = request('table_search', request('search', '')))
            <input type="hidden" name="table_search" value="{{ $tableSearch }}" data-preserve-table-search @disabled($tableSearch === '')>
            <label class="field">
                {{ __('Status') }}
                <select name="status">
                    <option value="">{{ __('All') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                </select>
            </label>
            <label class="field">
                {{ __('Outstanding') }}
                <select name="has_debt">
                    <option value="">{{ __('All') }}</option>
                    <option value="yes" @selected(request('has_debt') === 'yes')>{{ __('Has Debt') }}</option>
                </select>
            </label>
            <button type="submit" class="button-secondary">{{ __('Filter') }}</button>
        </form>
    </div>

    <div class="record-table-frame">
        <x-cms-table :records="$customers" class="record-table" :aria-label="__('Customers')">
            <thead>
                <tr>
                    <th scope="col">{{ __('Name') }}</th>
                    <th scope="col">{{ __('Phone') }}</th>
                    <th scope="col">{{ __('Email') }}</th>
                    <th scope="col" class="record-number">{{ __('Outstanding') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col" data-dt-order="disable" class="record-action-cell">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td class="record-name">{{ $customer->name }}</td>
                        <td>{{ $customer->phone ?? '—' }}</td>
                        <td>{{ $customer->email ?? '—' }}</td>
                        <td class="record-number">{{ \App\Support\Money::format($customer->outstanding_balance) }}</td>
                        <td><x-record-status :label="$customer->is_active ? __('Active') : __('Inactive')" :tone="$customer->is_active ? 'active' : 'muted'" /></td>
                        <td class="record-action-cell">
                            <div class="record-row-actions">
                                <x-crud-action action="view" :href="route('customers.show', $customer)" />
                                @can('customers.update')
                                    <x-crud-action action="edit" :href="route('customers.edit', $customer)" />
                                @endcan
                                @can('customers.delete')
                                    <form action="{{ route('customers.destroy', $customer) }}" method="POST"
                                        @include('components.confirm-action-attributes', ['prompt' => __('Delete customer?'), 'actionLabel' => __('Delete'), 'recordName' => $customer->name])>
                                        @csrf
                                        @method('DELETE')
                                        <x-crud-action action="delete" />
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="record-empty">{{ __('No customers found') }}</td></tr>
                @endforelse
            </tbody>
        </x-cms-table>
    </div>
</div>
@endsection
