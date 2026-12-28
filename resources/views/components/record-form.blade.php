@props(['action', 'back', 'method' => 'POST', 'submit' => __('Save')])

<form action="{{ $action }}" method="POST" {{ $attributes->class(['record-form']) }}>
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="record-form-fields">
        {{ $slot }}
    </div>
    <footer class="record-form-footer">
        <a href="{{ $back }}" class="button-secondary">{{ __('Cancel') }}</a>
        <button type="submit" class="button-primary">{{ $submit }}</button>
    </footer>
</form>
