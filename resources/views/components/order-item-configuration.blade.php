@props(['configuration', 'showSku' => false])
@if($configuration)
    @if($showSku)
        <span class="block cart-configuration">{{ __('SKU') }} {{ $configuration['sku'] }} @if($configuration['variant_name']) · {{ $configuration['variant_name'] }} @endif</span>
    @endif
    @foreach($configuration['choices'] as $choice)
        <span class="block cart-configuration">
            {{ $choice['group'] }}: {{ $choice['name'] }}
            @if(\App\Support\Money::cents($choice['delta'])) · +{{ \App\Support\Money::format($choice['delta']) }} @endif
        </span>
    @endforeach
    @if($configuration['note'] !== '')
        <span class="block cart-configuration">{{ __('Item note') }}: {{ $configuration['note'] }}</span>
    @endif
@endif
