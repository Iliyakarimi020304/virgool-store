@props(['product'])

<a {{ $attributes->merge(['class' => 'product-card']) }} href="{{ route('products.show', ['product' => $product->slug]) }}">
    <div class="product-image">
        <img src="{{ $product->images->first()?->url() ?? $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
    </div>
    <div class="product-info">
        <h3 class="product-name">{{ $product->name }}</h3>
        <div class="product-meta"><span>{{ $product->category }}</span><span class="product-price">{{ number_format($product->price_toman) }} تومان</span></div>
        <div class="product-swatches" aria-label="رنگ‌های محصول">
            @foreach ($product->variants->filter(fn ($variant): bool => $variant->availableStock() > 0)->unique('color_name') as $variant)
                <i class="product-swatch" style="background: {{ $variant->color_hex }}" title="{{ $variant->color_name }}"></i>
            @endforeach
        </div>
    </div>
</a>
