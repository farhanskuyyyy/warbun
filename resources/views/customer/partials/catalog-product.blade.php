<article class="catalog-product" data-catalog-card>
    <a class="catalog-product-image" href="{{ $product['url'] ?? '' }}" aria-label="{{ $product['name'] ?? '' }}">
        <img loading="lazy" @if(!empty($product['image'])) src="{{ $product['image'] }}" @else hidden @endif alt="">
        <span class="brand catalog-image-watermark" aria-hidden="true">warbun</span>
        <span class="product-type-placeholder" @if(!empty($product['image'])) hidden @endif>
            <span data-catalog-category>{{ $product['category'] ?? '' }}</span>
            <span data-catalog-unit>{{ $product['unit'] ?? '' }}</span>
        </span>
    </a>
    <div class="catalog-product-info">
        <p class="product-category" data-catalog-category @if(empty($product['category'])) hidden @endif>{{ $product['category'] ?? '' }}</p>
        <a data-catalog-product-link href="{{ $product['url'] ?? '' }}"><h2>{{ $product['name'] ?? '' }}</h2></a>
        <p class="product-price"><strong data-catalog-price>{{ $product['priceLabel'] ?? '' }}</strong> <span data-catalog-price-unit @if(empty($product['unit'])) hidden @endif>/ {{ $product['unit'] ?? '' }}</span></p>
        <p class="product-stock @if(isset($product) && empty($product['configurable']) && $product['stock'] <= 0) text-red-500 @endif">{{ $product['stockLabel'] ?? '' }}</p>
    </div>
    <div class="catalog-product-action">
        <button type="button" data-open-product data-product="{{ json_encode($product ?? []) }}" class="button-primary" @disabled(isset($product) && empty($product['configurable']) && $product['stock'] <= 0)>
            {{ !empty($product['configurable']) ? __('Choose your options') : (!isset($product) || $product['stock'] > 0 ? __('Add to cart') : __('Out of stock')) }}
        </button>
        <div class="quantity-controls catalog-quantity" data-catalog-quantity hidden>
            <button type="button" data-quantity-step="-1" aria-label="{{ __('Decrease quantity') }}">−</button>
            <input type="number" min="0" step="1" inputmode="numeric" aria-label="{{ __('Quantity in cart') }}">
            <button type="button" data-quantity-step="1" aria-label="{{ __('Increase quantity') }}">+</button>
        </div>
    </div>
</article>
