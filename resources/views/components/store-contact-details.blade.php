@props(['contact'])
@if($contact['example'])<p class="store-contact-example">{{ __('Example store details') }}</p>@endif
<dl class="store-contact-details">
    @if($contact['address'] !== '')
        <div><dt>{{ __('Store address') }}</dt><dd><address>{{ $contact['address'] }}</address></dd></div>
    @endif
    @if($contact['email'] !== '')
        <div><dt>{{ __('Email') }}</dt><dd>
            @if($contact['example']){{ $contact['email'] }}@else<a href="mailto:{{ str_replace('%40', '@', rawurlencode($contact['email'])) }}">{{ $contact['email'] }}</a>@endif
        </dd></div>
    @endif
    @if($contact['contact'] !== '')
        <div><dt>{{ __('Store contact') }}</dt><dd>
            @if($contact['phone'] !== '')<a href="tel:{{ $contact['phone'] }}">{{ $contact['contact'] }}</a>@else{{ $contact['contact'] }}@endif
        </dd></div>
    @endif
    @if($contact['hours'] !== '')
        <div><dt>{{ __('Opening hours') }}</dt><dd>{{ $contact['hours'] }}</dd></div>
    @endif
</dl>
