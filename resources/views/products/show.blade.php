@extends('layouts.store')

@section('title', $product->name.' | ویرگول')

@section('content')
    <div class="store-container product-detail">
        <p class="breadcrumb"><a href="{{ route('home') }}">خانه</a>　/　<a href="{{ route('home', ['category' => $product->category]) }}">{{ $product->category }}</a>　/　{{ $product->name }}</p>
        <section class="product-detail-grid" aria-labelledby="product-name">
            <div class="product-detail-photo">
                @if ($product->images->isNotEmpty())
                    <img id="product-main-image" src="{{ $product->images->first()->url() }}" alt="{{ $product->name }}" fetchpriority="high">
                    @if ($product->images->count() > 1)
                        <div class="product-image-thumbnails" role="group" aria-label="تصاویر دیگر محصول">
                            @foreach ($product->images as $index => $image)
                                <button class="product-image-thumbnail" type="button" data-gallery-image="{{ $image->url() }}" data-gallery-alt="{{ $product->name }} - {{ $index + 1 }}" aria-label="نمایش تصویر {{ $index + 1 }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">
                                    <img src="{{ $image->url() }}" alt="">
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <img id="product-main-image" src="{{ $product->image_url }}" alt="{{ $product->name }}" fetchpriority="high">
                @endif
            </div>
            <div class="product-detail-copy">
                <span class="store-eyebrow">{{ $product->category }} · ویرگول</span>
                <h1 id="product-name">{{ $product->name }}</h1>
                <p class="detail-price">{{ number_format($product->price_toman) }} <small>تومان</small></p>
                <p class="detail-description">{{ $product->description }}</p>

                @if ($availableVariants->isNotEmpty())
                    <div class="choice-group">
                        <div class="choice-title"><span>رنگ</span><span class="choice-caption" id="selected-color">انتخاب رنگ</span></div>
                        <div class="choice-options" role="group" aria-label="انتخاب رنگ">
                            @foreach ($availableVariants->unique('color_name') as $variant)
                                <button class="color-option" type="button" data-color="{{ $variant->color_name }}" aria-label="{{ $variant->color_name }}" aria-pressed="false"><span style="background:{{ $variant->color_hex }}"></span></button>
                            @endforeach
                        </div>
                    </div>

                    <div class="choice-group">
                        <div class="choice-title"><span>سایز</span><span class="choice-caption">موجودی هر ترکیب به‌روز است</span></div>
                        <div class="choice-options" role="group" aria-label="انتخاب سایز">
                            @foreach ($availableVariants->unique('size') as $variant)
                                <button class="size-option" type="button" data-size="{{ $variant->size }}" aria-pressed="false">{{ $variant->size }}</button>
                            @endforeach
                        </div>
                        <p class="choice-caption" id="variant-stock" aria-live="polite">برای دیدن موجودی، رنگ و سایز را انتخاب کن.</p>
                    </div>
                @else
                    <p class="detail-note">این محصول در حال حاضر موجود نیست.</p>
                @endif

                <details class="size-guide">
                    <summary>راهنمای انتخاب سایز</summary>
                    @if ($product->category === 'شلوار')
                        <p>برای انتخاب دقیق، دور کمر شلواری را که اندازه‌ات است اندازه بگیر و با اندازه واقعی این محصول مقایسه کن.</p>
                    @else
                        <p>برای انتخاب دقیق، دور سینه و قد یکی از لباس‌های اندازه‌ات را اندازه بگیر و با جدول اندازه این محصول مقایسه کن.</p>
                    @endif
                </details>

                <form action="{{ route('cart.items.store') }}" method="POST" id="add-to-cart-form">
                    @csrf
                    <input type="hidden" name="variant_id" id="selected-variant-id" value="">
                    <input type="hidden" name="quantity" value="1">
                    <button class="detail-add" id="add-to-bag" type="submit" disabled>افزودن به سبد خرید</button>
                </form>
                <p class="detail-feedback" id="feedback" role="status" aria-live="polite">{{ session('cart_status') ?? $errors->first('cart') }}</p>
                <p class="detail-note">افزودن به سبد خرید موجودی را رزرو نمی‌کند؛ موجودی هنگام نهایی‌کردن سفارش دوباره بررسی می‌شود.</p>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const mainProductImage = document.querySelector('#product-main-image');
        document.querySelectorAll('[data-gallery-image]').forEach((button) => {
            button.addEventListener('click', () => {
                mainProductImage.src = button.dataset.galleryImage;
                mainProductImage.alt = button.dataset.galleryAlt;
                document.querySelectorAll('[data-gallery-image]').forEach((thumbnail) => {
                    thumbnail.setAttribute('aria-pressed', String(thumbnail === button));
                });
            });
        });

        const availableVariants = @js($availableVariants->map(fn ($variant) => [
            'id' => $variant->id,
            'size' => $variant->size,
            'colorName' => $variant->color_name,
            'stockQuantity' => $variant->stock_quantity,
        ])->values());
        const selection = { color: '', size: '', variantId: null };
        const feedbackElement = document.querySelector('#feedback');
        const stockElement = document.querySelector('#variant-stock');
        const addButton = document.querySelector('#add-to-bag');
        const selectedVariantInput = document.querySelector('#selected-variant-id');

        function updateVariantSelection() {
            const variant = availableVariants.find((item) => item.colorName === selection.color && item.size === selection.size);
            selection.variantId = variant?.id ?? null;
            selectedVariantInput.value = variant?.id ?? '';

            if (variant) {
                addButton.disabled = false;
                stockElement.textContent = `موجودی این ترکیب: ${new Intl.NumberFormat('fa-IR').format(variant.stockQuantity)} عدد`;
            } else if (selection.color && selection.size) {
                addButton.disabled = true;
                stockElement.textContent = 'این ترکیب در حال حاضر موجود نیست.';
            } else {
                addButton.disabled = true;
                stockElement.textContent = 'برای دیدن موجودی، رنگ و سایز را انتخاب کن.';
            }
        }

        document.querySelectorAll('.color-option').forEach((button) => {
            button.addEventListener('click', () => {
                selection.color = button.dataset.color;
                selection.size = '';
                document.querySelector('#selected-color').textContent = selection.color;
                document.querySelectorAll('.color-option').forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
                document.querySelectorAll('.size-option').forEach((option) => {
                    const hasStock = availableVariants.some((variant) => variant.colorName === selection.color && variant.size === option.dataset.size);
                    option.disabled = !hasStock;
                    option.setAttribute('aria-pressed', 'false');
                });
                feedbackElement.textContent = '';
                updateVariantSelection();
            });
        });

        document.querySelectorAll('.size-option').forEach((button) => {
            button.addEventListener('click', () => {
                selection.size = button.dataset.size;
                document.querySelectorAll('.size-option').forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
                feedbackElement.textContent = '';
                updateVariantSelection();
            });
        });

    </script>
@endpush
