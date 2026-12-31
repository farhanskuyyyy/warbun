@props(['title', 'titleId', 'closeId' => null])
<header class="dialog-heading">
    <h2 id="{{ $titleId }}">{{ $title }}</h2>
    <button @if($closeId) id="{{ $closeId }}" @endif type="button" class="dialog-close" data-dialog-close aria-label="{{ __('Close') }}">
        <x-icon name="xmark" />
    </button>
</header>
