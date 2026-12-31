@props(['cartLink' => false])
<div {{ $attributes->class(['feedback-toast', 'no-print']) }} hidden>
    <span class="feedback-toast-icon" aria-hidden="true"><x-icon name="check" /><span>!</span></span>
    <div class="feedback-toast-copy">
        <p data-feedback-message data-workspace-toast-text></p>
        @if($cartLink)<a data-feedback-action href="{{ route('customer.cart') }}" hidden>{{ __('View cart') }}</a>@endif
    </div>
    <button type="button" data-feedback-dismiss data-workspace-toast-close aria-label="{{ __('Dismiss notification') }}"><x-icon name="xmark" /></button>
</div>
<p class="sr-only" role="status" aria-atomic="true" data-feedback-announcement></p>
