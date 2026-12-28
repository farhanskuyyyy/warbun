@php
    $customer = $customer ?? null;
    $creditHint = match (true) {
        !$customer?->user_id && $customer && auth()->user()->can('customers.create') => __('Create a customer login account before enabling credit.'),
        !$customer?->user_id => __('Credit purchases require a linked account.'),
        in_array($customer->debt_status, ['suspended', 'blocked'], true) => __('Credit is on hold for this customer.'),
        !$customer->user?->is_active => __('The linked account must be active to use credit.'),
        default => null,
    };
@endphp

<x-record-form :action="$customer ? route('customers.update', $customer) : route('customers.store')"
    :back="route('customers.index')" :method="$customer ? 'PUT' : 'POST'" data-customer-form
    data-linked-account="{{ $customer?->user_id ? 'true' : 'false' }}">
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
            <input id="field-email" type="email" name="email" value="{{ old('email', $customer?->email) }}" maxlength="255" autocomplete="email"
                @error('email') aria-invalid="true" aria-describedby="customer-email-error" @enderror>
            @error('email') <span class="field-error" id="customer-email-error">{{ $message }}</span> @enderror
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
            @if(!$customer->user_id)
                @can('customers.create')
                    <label class="record-check">
                        <input type="checkbox" id="customer-create-account" name="create_account" value="1"
                            aria-controls="customer-account-fields" @checked(old('create_account'))>
                        {{ __('Create customer login account') }}
                    </label>
                    <div class="record-form-fields" id="customer-account-fields" @if(!old('create_account')) hidden @endif>
                        <p class="record-hint">{{ __('The email above will be used to sign in.') }}</p>
                        <div class="record-fields-pair">
                            <label class="field">
                                {{ __('Password') }}
                                <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="255"
                                    @error('password') aria-invalid="true" aria-describedby="customer-password-error" @enderror>
                                @error('password') <span class="field-error" id="customer-password-error">{{ $message }}</span> @enderror
                            </label>
                            <label class="field">
                                {{ __('Confirm Password') }}
                                <input type="password" name="password_confirmation" autocomplete="new-password" maxlength="255">
                            </label>
                        </div>
                    </div>
                @endcan
            @endif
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
            <input type="checkbox" name="can_use_debt" value="1" aria-controls="creditLimitField" @if($creditHint) aria-describedby="customer-credit-rule" @endif
                @checked(old('can_use_debt', $customer?->can_use_debt ?? false)) @error('user_id') aria-invalid="true" @enderror>
            {{ __('Allow Debt Purchases') }}
        </label>
        @if($creditHint)
            <p id="customer-credit-rule" class="record-hint">{{ $creditHint }}</p>
        @endif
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
        const createAccount = customerForm.querySelector('#customer-create-account');
        const accountFields = customerForm.querySelector('#customer-account-fields');
        const accountSelect = customerForm.querySelector('#field-user_id');
        const creditHint = customerForm.querySelector('#customer-credit-rule');

        function syncAccountAndCredit() {
            const creating = createAccount?.checked ?? false;
            if (accountFields) {
                accountFields.hidden = !creating;
                accountFields.querySelectorAll('input').forEach(input => {
                    input.disabled = !creating;
                    input.required = creating;
                });
                customerForm.querySelector('#field-email').required = creating;
                creditHint.hidden = creating;
                if (creating) creditToggle.removeAttribute('aria-describedby');
                else creditToggle.setAttribute('aria-describedby', creditHint.id);
            }
            creditToggle.disabled = customerForm.dataset.linkedAccount !== 'true' && !creating && !accountSelect?.value;
            if (creditToggle.disabled) creditToggle.checked = false;
            creditLimit.hidden = !creditToggle.checked;
            creditLimit.querySelector('input').disabled = !creditToggle.checked;
        }
        creditToggle.addEventListener('change', syncAccountAndCredit);
        createAccount?.addEventListener('change', syncAccountAndCredit);
        accountSelect?.addEventListener('change', syncAccountAndCredit);
        syncAccountAndCredit();
    </script>
@endpush
