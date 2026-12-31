@props(['name' => 'password', 'label' => __('Password'), 'autocomplete' => 'current-password', 'minlength' => null, 'help' => null])
@php($descriptionIds = trim(($errors->has($name) ? 'error-'.$name.' ' : '').($help ? 'help-'.$name : '')))
<div class="field">
    <label for="field-{{ $name }}">{{ $label }}</label>
    <div class="password-control">
        <input id="field-{{ $name }}" type="password" name="{{ $name }}" required autocomplete="{{ $autocomplete }}" @if($minlength) minlength="{{ $minlength }}" @endif @error($name) aria-invalid="true" @enderror @if($descriptionIds) aria-describedby="{{ $descriptionIds }}" @endif>
        <button type="button" data-password-toggle="field-{{ $name }}" data-show="{{ __('Show password') }}" data-hide="{{ __('Hide password') }}" data-show-text="{{ __('Show') }}" data-hide-text="{{ __('Hide') }}" aria-label="{{ __('Show password') }}" aria-controls="field-{{ $name }}" aria-pressed="false">{{ __('Show') }}</button>
    </div>
    @error($name)<p id="error-{{ $name }}" class="field-error">{{ $message }}</p>@enderror
    @if($help)<p id="help-{{ $name }}" class="auth-field-help">{{ $help }}</p>@endif
</div>
