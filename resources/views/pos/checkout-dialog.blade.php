<dialog id="pos-checkout-dialog" class="store-overlay" aria-labelledby="pos-checkout-title"
        data-pos-payment-title="{{ __('Payment') }}" data-pos-cash-title="{{ __('Cash payment') }}">
    <header class="dialog-heading">
        <h2 id="pos-checkout-title">{{ __('Payment') }}</h2>
        <button type="button" class="dialog-close" data-pos-checkout-close aria-label="{{ __('Close') }}"><x-icon name="xmark" /></button>
    </header>
    <ol class="pos-checkout-steps" aria-label="{{ __('Checkout steps') }}">
        <li data-pos-step-indicator="1" aria-current="step"><span>1</span>{{ __('Payment') }}</li>
        <li data-pos-step-indicator="2"><span>2</span>{{ __('Customer') }}</li>
        <li data-pos-step-indicator="3"><span>3</span>{{ __('Order type') }}</li>
        <li data-pos-step-indicator="4"><span>4</span>{{ __('Review') }}</li>
    </ol>
    <div class="store-overlay-body pos-payment-body">
        <section class="pos-checkout-step" data-pos-checkout-step="1" aria-labelledby="posPaymentMethod">
            <div class="pos-payment-total">
                <span>{{ __('Subtotal') }}</span>
                <strong id="paymentTotal">Rp 0</strong>
            </div>
            <fieldset id="paymentMethod" class="pos-payment-methods">
                <legend id="posPaymentMethod">{{ __('Payment Method') }}</legend>
                @foreach(['cash', 'transfer', 'ewallet', 'qr', 'debt'] as $method)
                    <label>
                        <input type="radio" name="payment_method" value="{{ $method }}" @checked($method === 'cash')>
                        <span>{{ __('status.'.$method) }}</span>
                    </label>
                @endforeach
            </fieldset>
            @can('sales.override-discount')
                <details id="posDiscountOptions" class="pos-payment-options">
                    <summary>{{ __('Discount') }}</summary>
                    <label class="field">{{ __('Discount') }}<input id="discount" type="number" inputmode="decimal" min="0" step="0.01" value="0" aria-describedby="posDiscountError"></label>
                    <p id="posDiscountError" class="pos-credit-info is-error" role="status"></p>
                </details>
            @endcan
            <div id="paymentCustomerSlot" hidden></div>
        </section>

        <section class="pos-checkout-step" data-pos-checkout-step="2" aria-label="{{ __('Customer') }}" hidden>
            <div id="customerStepSlot">
                <div id="posCustomerPicker" class="pos-customer-picker">
                    <div class="pos-customer-heading">
                        <label for="posCustomerSearch">{{ __('Customer') }}</label>
                        @can('customers.create')
                            <button id="newCustomerBtn" type="button" class="button-secondary"><x-icon name="user-plus" />{{ __('Add customer') }}</button>
                        @endcan
                    </div>
                    <select id="customerId" hidden>
                        <option value="">{{ __('Walk-in customer') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->phone ? ' · '.$customer->phone : '' }}</option>
                        @endforeach
                    </select>
                    <input id="posCustomerSearch" type="search" autocomplete="off" placeholder="{{ __('Search by name or phone') }}" aria-controls="posCustomerResults">
                    <p id="posCustomerSelection" class="pos-customer-selection" role="status" tabindex="-1"></p>
                    <p id="creditInfo" class="pos-credit-info" role="status"></p>
                    <div id="posCustomerResults" class="pos-customer-results" role="group" aria-label="{{ __('Customer matches') }}"></div>
                </div>
            </div>
        </section>

        <section class="pos-checkout-step" data-pos-checkout-step="3" aria-labelledby="posOrderType" hidden>
            <fieldset class="pos-fulfillment">
                <legend id="posOrderType">{{ __('Order type') }}</legend>
                <label><input type="radio" name="fulfillment_type" value="in_store" checked><span>{{ __('Direct sale') }}</span></label>
                <label><input type="radio" name="fulfillment_type" value="delivery"><span><x-icon name="truck" />{{ __('Delivery') }}</span></label>
            </fieldset>
            <div id="posDeliveryCustomerRequired" class="pos-delivery-fields pos-delivery-customer-required" hidden>
                <p>{{ __('Choose a customer before setting up delivery.') }}</p>
                <button type="button" class="button-secondary" data-pos-choose-delivery-customer>{{ __('Choose customer') }}</button>
            </div>
            <div id="deliveryFields" class="pos-delivery-fields" hidden>
                <x-address-selector address-id="shippingAddress" address-name="shipping_address" point-id="posDelivery" />
                <p>{{ __('Shipping fee') }}: <strong id="shippingFee">…</strong></p>
                <p>{{ __('Verify the recipient address and phone number.') }}</p>
                <p id="posDeliveryError" class="pos-inline-error" role="alert"></p>
                <button id="posDeliveryRetry" type="button" class="button-secondary" hidden>{{ __('Retry shipping estimate') }}</button>
            </div>
        </section>

        <section class="pos-checkout-step" data-pos-checkout-step="4" aria-labelledby="posReviewTitle" hidden>
            <div class="pos-payment-total">
                <span id="posReviewTitle">{{ __('Total') }}</span>
                <strong id="posReviewTotal">Rp 0</strong>
            </div>
            <p class="pos-quick-description" data-pos-cash-only hidden>{{ __('Walk-in customer') }} · {{ __('Direct sale') }}</p>
            <dl class="pos-checkout-review" data-pos-guided-only>
                <div><dt>{{ __('Payment Method') }}</dt><dd id="posReviewMethod"></dd></div>
                <div><dt>{{ __('Customer') }}</dt><dd id="posReviewCustomer"></dd></div>
                <div><dt>{{ __('Order type') }}</dt><dd id="posReviewOrder"></dd></div>
                <div id="posReviewDelivery" hidden><dt>{{ __('Shipping fee') }}</dt><dd id="posReviewShipping"></dd></div>
                <div id="posReviewDiscount" hidden><dt>{{ __('Discount') }}</dt><dd id="posReviewDiscountAmount"></dd></div>
            </dl>
            <p id="posReviewAddress" class="pos-credit-info" hidden></p>
            <div class="pos-payment-amounts">
                <div class="pos-payment-entry">
                    <label class="field" for="paidAmount">
                        <span id="paidAmountLabel">{{ __('Paid amount') }}</span>
                        <span class="pos-payment-amount">
                            <span aria-hidden="true">Rp</span>
                            <input id="paidAmount" type="number" inputmode="decimal" min="0" step="0.01" value="0" required
                                aria-describedby="paymentHint depositHelp">
                        </span>
                    </label>
                    <button id="exactAmount" type="button" class="button-secondary" data-pos-exact-label="{{ __('Use exact total') }}" data-pos-cash-label="{{ __('Exact cash') }}">{{ __('Use exact total') }}</button>
                </div>
                <p id="paymentHint" class="pos-credit-info" role="status"></p>
                <p id="depositHelp" class="pos-credit-info" hidden>{{ __('For credit, enter the cash deposit or 0. The remainder becomes debt. For full payment, select another payment method.') }}</p>
                <p id="paymentChange" class="pos-payment-result">
                    <span>{{ __('Change') }}</span>
                    <strong id="changeTotal" aria-live="polite">Rp 0</strong>
                </p>
                <p id="debtPreview" class="pos-payment-result" role="status" hidden></p>
            </div>

            <details id="posPaymentOptions" class="pos-payment-options" data-pos-guided-only>
                <summary>{{ __('Sale options') }}</summary>
                <div class="pos-payment-option-fields">
                    <label class="field">{{ __('Order notes') }}<input id="saleNotes" maxlength="2000"></label>
                    <label class="field">
                        {{ __('Receipt paper') }}
                        <select id="receiptPaper"><option value="80">80 mm</option><option value="58">58 mm</option></select>
                    </label>
                </div>
            </details>
            <label class="pos-print-choice"><input id="printReceipt" type="checkbox" checked><span>{{ __('Print automatically when the receipt opens') }}</span></label>
            <button type="button" class="button-secondary pos-quick-options" data-pos-guided-checkout data-pos-cash-only hidden>{{ __('Other methods, customer or delivery') }}</button>
        </section>
    </div>
    <footer class="pos-checkout-actions">
        <p id="saleError" role="alert"></p>
        <button type="button" class="button-secondary" data-pos-checkout-back hidden>{{ __('Back') }}</button>
        <button type="button" class="button-primary" data-pos-checkout-next>{{ __('Continue') }}</button>
        <button id="payBtn" type="submit" class="button-primary" disabled hidden>{{ __('Complete sale') }}</button>
    </footer>
</dialog>
