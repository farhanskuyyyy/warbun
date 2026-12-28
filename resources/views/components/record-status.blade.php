@props(['label', 'tone' => 'muted'])

<span {{ $attributes->class(['record-status', 'record-status--'.$tone]) }}>{{ $label }}</span>
