@php($supplier = $supplier ?? null)

<x-record-form :action="$supplier ? route('suppliers.update', $supplier) : route('suppliers.store')"
    :back="route('suppliers.index')" :method="$supplier ? 'PUT' : 'POST'">
    <label class="field">
        {{ __('Name *') }}
        <input id="field-name" name="name" value="{{ old('name', $supplier?->name) }}" maxlength="255" required autocomplete="organization" @error('name') aria-invalid="true" @enderror>
    </label>
    <div class="record-fields-pair">
        <label class="field">
            {{ __('Contact Person') }}
            <input id="field-contact_person" name="contact_person" value="{{ old('contact_person', $supplier?->contact_person) }}" maxlength="255" autocomplete="name">
        </label>
        <label class="field">
            {{ __('Phone') }}
            <input id="field-phone" type="tel" name="phone" value="{{ old('phone', $supplier?->phone) }}" maxlength="20" autocomplete="tel">
        </label>
    </div>
    <label class="field">
        {{ __('Email') }}
        <input id="field-email" type="email" name="email" value="{{ old('email', $supplier?->email) }}" maxlength="255" autocomplete="email" @error('email') aria-invalid="true" @enderror>
    </label>
    <label class="field">
        {{ __('Address') }}
        <textarea id="field-address" name="address" rows="2" autocomplete="street-address">{{ old('address', $supplier?->address) }}</textarea>
    </label>
    <label class="field">
        {{ __('Notes') }}
        <textarea id="field-notes" name="notes" rows="2">{{ old('notes', $supplier?->notes) }}</textarea>
    </label>
    <label class="record-check">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier?->is_active ?? true))>
        {{ __('Active') }}
    </label>
</x-record-form>
