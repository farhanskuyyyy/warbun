@foreach($products as $product)
    <li>
        <a class="landing-product" href="{{ route('customer.product', $product) }}">
            <x-product-thumbnail :image="$product->imageUrl()" :icon="$categoryIcons[$product->category?->slug] ?? 'box'"
                class="landing-product-photo" watermark />
            <div class="landing-product-details">
                @if($product->category)
                    <p>{{ $product->category->name }}</p>
                @endif
                <h3>{{ $product->name }}</h3>
                <strong>{{ \App\Support\Money::format($product->selling_price) }}</strong>
                <span class="landing-product-quantity" data-product-quantity="{{ $product->id }}"></span>
                @if($product->current_stock <= 0)
                    <span class="landing-product-stock">{{ __('Out of stock') }}</span>
                @endif
            </div>
        </a>
    </li>
@endforeach
