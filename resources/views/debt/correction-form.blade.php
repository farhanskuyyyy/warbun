@php($correctionFailed = $errors->any() && old('debt_form') === 'correction')
<details class="debt-correction" @if($correctionFailed) open @endif>
    <summary>{{ __('Debt correction') }}</summary>
    <form method="POST" action="{{ route('debt.correction') }}" class="record-form">
        @csrf
        <input type="hidden" name="debt_form" value="correction">
        <div class="record-form-fields">
            <label class="field">
                {{ __('Customer *') }}
                <select name="customer_id" required>
                    <option value="">{{ __('Select Customer') }}</option>
                    @foreach($payableCustomers as $customer)
                        <option value="{{ $customer->id }}" @selected($correctionFailed && old('customer_id') == $customer->id)>
                            {{ $customer->name }} · {{ \App\Support\Money::format($customer->outstanding_balance) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="record-fields-pair">
                <label class="field">
                    {{ __('Type') }}
                    <select name="type" required>
                        @can('debt.adjust')
                            <option value="adjustment" @selected($correctionFailed && old('type') === 'adjustment')>{{ __('status.adjustment') }}</option>
                        @endcan
                        @can('debt.write-off')
                            <option value="write_off" @selected($correctionFailed && old('type') === 'write_off')>{{ __('status.write_off') }}</option>
                        @endcan
                    </select>
                </label>
                <label class="field">
                    {{ __('Amount (Rp) *') }}
                    <input name="amount" type="number" min="0.01" step="0.01" inputmode="decimal" value="{{ $correctionFailed ? old('amount') : '' }}" required>
                </label>
            </div>
            <label class="field">
                {{ __('Reason') }}
                <input name="reason" maxlength="255" value="{{ $correctionFailed ? old('reason') : '' }}" required>
            </label>
        </div>
        <footer class="record-form-footer">
            <button class="button-primary">{{ __('Record correction') }}</button>
        </footer>
    </form>
</details>
