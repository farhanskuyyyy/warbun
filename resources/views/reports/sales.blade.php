@extends('layouts.app')
@section('title', __('Sales report'))
@section('header', __('Sales report'))
@section('content')<form class="flex flex-wrap gap-3 mb-4"><label class="field">{{ __('From') }}<input type="date" name="date_from" value="{{ $dateFrom->toDateString() }}"></label><label class="field">{{ __('To') }}<input type="date" name="date_to" value="{{ $dateTo->toDateString() }}"></label><label class="field">{{ __('Channel') }}
    <select name="channel">
        @foreach(['all'=>'All channels','online'=>'Online store','pos'=>'POS'] as $key => $label)
            <option value="{{ $key }}" @selected(($filters['channel'] ?? 'all') === $key)>{{ __($label) }}</option>
        @endforeach
    </select>
</label>
@foreach(['product'=>'Product name','sku'=>'Variant SKU','option'=>'Group or choice'] as $key => $label)
    <label class="field">{{ __($label) }}<input name="{{ $key }}" maxlength="100" value="{{ $filters[$key] ?? '' }}"></label>
@endforeach
<button class="button-primary">{{ __('Filter') }}</button></form><div class="panel mb-4"><p>{{ __('Gross sales') }}: {{ \App\Support\Money::format($grossSales) }}</p><p>{{ __('Discount') }}: {{ \App\Support\Money::format($totalDiscounts) }}</p><p>{{ __('Refund') }}: {{ \App\Support\Money::format($refundTotal) }}</p><p>{{ __('Net sales') }}: {{ \App\Support\Money::format($totalSales) }}</p><p>{{ __('Transactions') }}: {{ $totalTransactions }}</p><p>{{ __('Average transaction') }}: {{ \App\Support\Money::format($avgTransaction) }}</p></div><div class="panel overflow-x-auto"><x-cms-table aria-label="{{ __('Daily sales') }}" class="w-full"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Total') }}</th><th>{{ __('Transactions') }}</th></tr></thead><tbody>@forelse($dailySales as $d)<tr><td>{{ $d->date }}</td><td data-order="{{ $d->total }}">{{ \App\Support\Money::format($d->total) }}</td><td>{{ $d->count }}</td></tr>@empty<tr><td colspan="3">{{ __('No transactions yet') }}</td></tr>@endforelse</tbody></x-cms-table></div><section class="panel mt-4 space-y-3" aria-labelledby="option-sales-title">
    <h2 id="option-sales-title" class="text-xl font-semibold">{{ __('Option sales') }}</h2>
    <p>{{ __('Each row counts units sold with that choice. Extra revenue is included in gross sales above. Returns use the refund date.') }}</p>
    <div class="overflow-x-auto">
        <x-cms-table aria-label="{{ __('Option sales') }}" class="w-full">
            <thead><tr>
                @foreach(['Product', 'SKU', 'Option group', 'Choice', 'Units sold', 'Extra revenue', 'Option discount', 'Units returned', 'Option refund', 'Net extra revenue'] as $head)
                    <th scope="col">{{ __($head) }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @forelse($optionSales as $row)
                    <tr>
                        <td>{{ $row['product'] }}</td><td>{{ $row['sku'] }}</td><td>{{ $row['group'] }}</td><td>{{ $row['choice'] }}</td>
                        <td>{{ $row['units'] }}</td>
                        @foreach(['gross','discount','returned','refund','net'] as $key)
                            <td data-order="{{ $row[$key] }}">{{ $key === 'returned' ? $row[$key] : \App\Support\Money::format(\App\Support\Money::decimal($row[$key])) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="10">{{ __('No option activity in this period.') }}</td></tr>
                @endforelse
            </tbody>
        </x-cms-table>
    </div>
</section>
@endsection
