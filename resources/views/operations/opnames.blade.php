@extends('layouts.app')
@section('title', __('Stock Opname'))
@section('header', __('Stock Opname'))

@section('content')
@can('inventory.opname')
    <form method="POST" action="{{ route('opnames.store') }}" class="panel opname-form" id="opname-form">
        @csrf
        <header class="opname-heading opname-form-heading">
            <h2>{{ __('Record a stock count') }}</h2>
            <a class="button-secondary" href="#opname-history">{{ __('Count history') }}</a>
            <p>{{ __('Enter the quantity you counted. Use 0 when there is no stock, and leave other products blank.') }}</p>
        </header>

        @if($products->isEmpty())
            <p class="opname-empty">{{ __('There are no active products to count.') }}</p>
        @else
            <div class="opname-tools">
                <label class="field" data-opname-enhanced hidden>
                    {{ __('Find a product') }}
                    <input type="search" data-opname-search aria-controls="opname-products" autocomplete="off" placeholder="{{ __('Name, SKU, or barcode') }}">
                </label>
                <label class="field" data-opname-enhanced hidden>
                    {{ __('Count status') }}
                    <select data-opname-filter aria-controls="opname-products">
                        <option value="all">{{ __('All products') }}</option>
                        <option value="uncounted">{{ __('Not counted') }}</option>
                        <option value="counted">{{ __('Counted') }}</option>
                        <option value="different">{{ __('Has a difference') }}</option>
                    </select>
                </label>
            </div>

            <div class="opname-table-scroll">
                <x-cms-table editable class="opname-table w-full" id="opname-products">
                    <thead>
                        <tr>
                            <th>{{ __('Product') }}</th>
                            <th>{{ __('Expected stock') }}</th>
                            <th data-dt-order="disable">{{ __('Physical stock') }}</th>
                            <th data-dt-order="disable">{{ __('Difference') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $product)
                            @php($previous = old("items.{$product->id}.physical_stock"))
                            <tr data-opname-row data-expected="{{ $product->current_stock }}" data-barcode="{{ $product->barcode }}">
                                <td>
                                    <span class="opname-product"><strong>{{ $product->name }}</strong><small>{{ $product->sku }}</small></span>
                                    <input type="hidden" name="items[{{ $product->id }}][product_id]" value="{{ $product->id }}">
                                </td>
                                <td class="opname-number">{{ $product->current_stock }}</td>
                                <td>
                                    <input type="number" min="0" max="1000000" step="1" inputmode="numeric"
                                        aria-label="{{ __('Physical stock') }} {{ $product->name }}"
                                        name="items[{{ $product->id }}][physical_stock]" value="{{ is_scalar($previous) ? $previous : '' }}"
                                        placeholder="—" data-opname-quantity>
                                </td>
                                <td class="opname-number"><span data-opname-difference>—</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-cms-table>
            </div>
            <p class="opname-empty" data-opname-empty role="status" hidden>{{ __('No products match the search or count status.') }}</p>

            <footer class="opname-submit">
                <label class="field">
                    {{ __('Reason') }}
                    <input name="reason" value="{{ is_string(old('reason')) ? old('reason') : '' }}" required maxlength="255" placeholder="{{ __('Example: Weekly shelf count') }}">
                </label>
                <div>
                    <p class="opname-progress" data-opname-progress
                        data-progress="{{ __(':count of :total counted') }}"
                        data-differences="{{ __('Differences: :count') }}"
                        role="status" hidden></p>
                    <p>{{ __('Stock changes after approval.') }}</p>
                </div>
                <button class="button-primary" data-opname-submit>{{ __('Submit for approval') }}</button>
            </footer>
        @endif
    </form>
@endcan

<section id="opname-history" class="panel opname-history" aria-labelledby="opname-history-title">
    <header class="opname-heading">
        <h2 id="opname-history-title">{{ __('Count history') }}</h2>
        @if(session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
    </header>
    @forelse($opnames as $opname)
        <details id="opname-{{ $opname->id }}" class="opname-record" @if(request()->session()->get('approved_opname') === $opname->id) open @endif>
            <summary>
                <span>
                    <strong>{{ $opname->reason }}</strong>
                    <span class="opname-record-meta">
                        <time datetime="{{ $opname->created_at->toAtomString() }}">{{ $opname->created_at->translatedFormat('d M Y H:i') }}</time>
                        <span>{{ __(':count products', ['count' => $opname->items->count()]) }}</span>
                    </span>
                </span>
                <x-transaction-status :status="$opname->status === 'approved' ? 'completed' : $opname->status" :label="__('status.'.$opname->status)" />
            </summary>
            <div class="opname-record-body">
                <p class="opname-reference">{{ $opname->reference_number }}</p>
                <ul class="opname-record-lines">
                    @foreach($opname->items as $item)
                        @php($difference = $item->physical_stock - $item->expected_stock)
                        <li>
                            <strong>{{ $item->product->name }}</strong>
                            <span>{{ __('Expected stock') }} {{ $item->expected_stock }}</span>
                            <span>{{ __('Physical stock') }} {{ $item->physical_stock }}</span>
                            <span>{{ __('Difference') }} <strong class="opname-number" data-direction="{{ $difference <=> 0 }}">{{ $difference > 0 ? '+' : '' }}{{ $difference }}</strong></span>
                        </li>
                    @endforeach
                </ul>
                @can('inventory.approve-adjustment')
                    @if($opname->status === 'pending')
                        <form method="POST" action="{{ route('opnames.approve', ['opname' => $opname, 'page' => $opnames->currentPage()]) }}" class="opname-approval">
                            @csrf
                            <p>{{ __('Approval applies these differences to stock.') }}</p>
                            <button class="button-primary">{{ __('Approve count') }}</button>
                        </form>
                    @endif
                @endcan
            </div>
        </details>
    @empty
        <p class="opname-empty">{{ __('No stock counts have been submitted.') }}</p>
    @endforelse
    {{ $opnames->links() }}
</section>
@endsection
