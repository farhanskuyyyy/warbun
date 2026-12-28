@php($paymentFailed = $errors->any() && old('debt_form') === 'payment')
@php($method = $paymentFailed ? old('payment_method', 'cash') : 'cash')
@php($method = $method === 'cash' && !$canTakeCash ? 'transfer' : $method)
<dialog id="paymentModal" class="warbun-dialog debt-payment-dialog" data-modal-name="debt-payment"
    aria-labelledby="paymentModal-title" @if($paymentFailed) data-initial-open @endif>
    <header class="debt-dialog-heading">
        <h2 id="paymentModal-title">{{ __('Record Debt Payment') }}</h2>
        <button type="button" class="button-secondary" aria-label="{{ __('Close') }}" onclick="this.closest('dialog').close()"><x-icon name="xmark" /></button>
    </header>
    <form action="{{ route('debt.payment') }}" method="POST" class="debt-payment-form">
        @csrf
        <input type="hidden" name="debt_form" value="payment">
        <input type="hidden" name="request_key" value="{{ $paymentFailed ? old('request_key') : (string) \Illuminate\Support\Str::uuid() }}">
        <div class="record-form-fields">
            @if($paymentFailed)
                <x-input-error :messages="$errors->all()" class="record-dialog-errors" role="alert" />
            @endif
            <label class="field">
                {{ __('Customer *') }}
                <select id="paymentModal-customer_id" name="customer_id" required autofocus>
                    <option value="">{{ __('Select Customer') }}</option>
                    @foreach($payableCustomers as $customer)
                        <option value="{{ $customer->id }}" @selected($paymentFailed && old('customer_id') == $customer->id)>
                            {{ $customer->name }} · {{ \App\Support\Money::format($customer->outstanding_balance) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="record-fields-pair">
                <label class="field">
                    {{ __('Amount (Rp) *') }}
                    <input id="paymentModal-amount" type="number" name="amount" min="0.01" step="0.01" inputmode="decimal"
                        value="{{ $paymentFailed ? old('amount') : '' }}" required>
                </label>
                <label class="field">
                    {{ __('Payment Method *') }}
                    <select id="paymentModal-payment_method" name="payment_method" required @unless($canTakeCash) aria-describedby="debt-cash-rule" @endunless>
                        @foreach(['cash', 'transfer', 'ewallet', 'other'] as $option)
                            <option value="{{ $option }}" @disabled($option === 'cash' && !$canTakeCash) @selected($method === $option)>{{ __('status.'.$option) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @unless($canTakeCash)
                <p class="record-hint" id="debt-cash-rule">{{ __('Cash payments require an active cashier shift.') }}</p>
            @endunless
            <label class="field">
                {{ __('Notes') }}
                <textarea id="paymentModal-notes" name="notes" rows="2" maxlength="2000">{{ $paymentFailed ? old('notes') : '' }}</textarea>
            </label>
        </div>
        <footer class="record-form-footer">
            <button type="button" class="button-secondary" onclick="this.closest('dialog').close()">{{ __('Cancel') }}</button>
            <button type="submit" class="button-primary">{{ __('Record Payment') }}</button>
        </footer>
    </form>
</dialog>
