@php($record = $record ?? null)

<x-record-form :action="$record ? route($resource.'.update', $record) : route($resource.'.store')"
    :back="route($resource.'.index')" :method="$record ? 'PUT' : 'POST'">
    <label class="field">
        {{ __('Name *') }}
        <input id="field-name" name="name" value="{{ old('name', $record?->name) }}" maxlength="255" required @error('name') aria-invalid="true" @enderror>
    </label>
    @if(isset($extraField))
        <label class="field">
            {{ __($extraField['label']) }}
            <input id="field-{{ $extraField['name'] }}" name="{{ $extraField['name'] }}" maxlength="{{ $extraField['length'] }}"
                value="{{ old($extraField['name'], $record?->{$extraField['name']}) }}" @error($extraField['name']) aria-invalid="true" @enderror>
        </label>
    @endif
    @if($hasDescription ?? false)
        <label class="field">
            {{ __('Description') }}
            <textarea id="field-description" name="description" rows="3">{{ old('description', $record?->description) }}</textarea>
        </label>
    @endif
    <label class="record-check">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $record?->is_active ?? true))>
        {{ __('Active') }}
    </label>
</x-record-form>
