@props(['product' => null])
<section class="mt-8 space-y-4 border-t border-[var(--line)] pt-6" data-option-editor aria-labelledby="product-options-heading">
    <h2 id="product-options-heading" class="text-xl font-bold">{{ __('Product options') }}</h2>
    <p>{{ __('Use options for extras. Use variants to sell a different SKU with its own price and stock.') }}</p>
    <input type="hidden" name="option_config" value="{{ old('option_config', json_encode($product?->option_groups ?? [])) }}">
    @if($product)
        <input type="hidden" name="option_revision" value="{{ old('option_revision', app(\App\Services\ProductOptions::class)->revision($product->option_groups ?? [])) }}">
    @endif
    @foreach($errors->get('option_groups*') as $messages)
        @foreach($messages as $message)
            <p role="alert" class="text-red-600">{{ $message }}</p>
        @endforeach
    @endforeach
    <div class="space-y-4" data-option-groups></div>
    <button type="button" class="button-secondary" data-new-group>{{ __('Add option group') }}</button>
    <template data-group-template>
        <fieldset class="option-editor-group">
            <legend>{{ __('Option group') }}</legend>
            <div class="option-editor-fields">
                <label>{{ __('Group name') }} <input data-field="name" maxlength="100" required></label>
                <label>{{ __('Minimum choices') }} <input data-field="min" type="number" min="0" max="24" required></label>
                <label>{{ __('Maximum choices') }} <input data-field="max" type="number" min="1" max="24" required></label>
                <label class="option-check"><input data-field="active" type="checkbox"> {{ __('Active') }}</label>
                <label class="option-check"><input data-field="variant" type="checkbox"> {{ __('Inventory variant') }}</label>
            </div>
            <div class="space-y-3" data-option-choices></div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="button-secondary" data-new-choice>{{ __('Add choice') }}</button>
                <button type="button" class="button-secondary" data-move-earlier>{{ __('Move earlier') }}</button>
                <button type="button" class="button-secondary" data-move-later>{{ __('Move later') }}</button>
                <button type="button" class="button-secondary" data-remove-group>{{ __('Remove group') }}</button>
            </div>
        </fieldset>
    </template>
    <template data-choice-template>
        <fieldset class="option-editor-choice">
            <legend>{{ __('Choice') }}</legend>
            <div class="option-editor-fields">
                <label>{{ __('Choice name') }} <input data-field="name" maxlength="100" required></label>
                <label>{{ __('Extra price (Rp)') }} <input data-field="delta" type="number" min="0" max="999999999999.99" step=".01" required></label>
                <label>{{ __('Variant SKU') }}
                    <select data-field="variant_product_id">
                        <option value="">{{ __('Select SKU') }}</option>
                        @foreach(app(\App\Services\ProductOptions::class)->editorItems() as $sku)
                            @if($sku['id'] !== $product?->id)
                                <option value="{{ $sku['id'] }}">{{ $sku['label'] }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
                <label class="option-check"><input data-field="active" type="checkbox"> {{ __('Active') }}</label>
                <label class="option-check"><input data-field="default" type="checkbox"> {{ __('Preselected') }}</label>
                <button type="button" class="button-secondary" data-move-earlier>{{ __('Move earlier') }}</button>
                <button type="button" class="button-secondary" data-move-later>{{ __('Move later') }}</button>
                <button type="button" class="button-secondary" data-remove-choice>{{ __('Remove choice') }}</button>
            </div>
        </fieldset>
    </template>
</section>
