@props(['image' => null, 'icon' => 'box', 'watermark' => false])

<span {{ $attributes->class(['product-thumbnail']) }} aria-hidden="true">
    <img @if($image) src="{{ $image }}" @else hidden @endif alt="" loading="lazy" decoding="async">
    <x-icon :name="$icon" />
    @if($watermark)
        <span class="brand catalog-image-watermark">warbun</span>
    @endif
</span>
