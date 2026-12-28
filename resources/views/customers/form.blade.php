@php($customer = $customer ?? null)

<x-record-form :action="$customer ? route('customers.update', $customer) : route('customers.store')"
    :back="route('customers.index')" :method="$customer ? 'PUT' : 'POST'" data-customer-form>
    <label class="field">
        {{ __('Name *') }}
        <input id="field-name" name="name" value="{{ old('name', $customer?->name) }}" maxlength="255" required autocomplete="name" @error('name') aria-invalid="true" @enderror>
    </label>
    <div class="record-fields-pair">
        <label class="field">
            {{ __('Phone') }}
            <input id="field-phone" type="tel" name="phone" value="{{ old('phone', $customer?->phone) }}" maxlength="20" autocomplete="tel" @error('phone') aria-invalid="true" @enderror>
        </label>
        <label class="field">
            {{ __('Email') }}
            <input id="field-email" type="email" name="email" value="{{ old('email', $customer?->email) }}" maxlength="255" autocomplete="email" @error('email') aria-invalid="true" @enderror>
        </label>
    </div>
    <label class="field">
        {{ __('Address') }}
        <textarea id="field-address" name="address" rows="2" autocomplete="street-address">{{ old('address', $customer?->address) }}</textarea>
    </label>

    <fieldset class="record-fieldset">
        <legend>{{ __('Account and credit') }}</legend>
        @if($customer)
            <dl class="record-account"><dt>{{ __('Registered account') }}</dt><dd>{{ $customer->user?->email ?? __('No linked account') }}</dd></dl>
            <label class="record-check">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active))>
                {{ __('Active') }}
            </label>
        @else
            <label class="field">
                {{ __('Registered account') }}
                <select name="user_id" id="field-user_id" @error('user_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('No linked account') }}</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" @selected(old('user_id') == $account->id)>{{ $account->name }} · {{ $account->email }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label class="record-check">
            <input type="hidden" name="can_use_debt" value="0">
            <input type="checkbox" name="can_use_debt" value="1" aria-controls="creditLimitField" aria-describedby="customer-credit-rule"
                @checked(old('can_use_debt', $customer?->can_use_debt ?? false)) @error('user_id') aria-invalid="true" @enderror>
            {{ __('Allow Debt Purchases') }}
        </label>
        <p id="customer-credit-rule" class="record-hint">{{ __('Credit purchases require a linked account.') }}</p>
        <label class="field" id="creditLimitField">
            {{ __('Credit limit (Rp)') }}
            <input id="field-credit_limit" type="number" name="credit_limit" min="0" step="0.01" inputmode="decimal"
                value="{{ old('credit_limit', $customer?->credit_limit ?? 0) }}" @error('credit_limit') aria-invalid="true" @enderror>
        </label>
    </fieldset>
</x-record-form>

@push('scripts')
    <script>
        const customerForm = document.querySelector('[data-customer-form]');
        const creditToggle = customerForm.querySelector('input[type="checkbox"][name="can_use_debt"]');
        const creditLimit = customerForm.querySelector('#creditLimitField');
        function syncCreditLimit() {
            creditLimit.hidden = !creditToggle.checked;
            creditLimit.querySelector('input').disabled = !creditToggle.checked;
        }
        creditToggle.addEventListener('change', syncCreditLimit);
        syncCreditLimit();
    </script>
@endpush
