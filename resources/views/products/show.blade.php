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
                <button class="product-image-expand" id="open-product-image-viewer" type="button" aria-label="نمایش تصویر محصول در اندازه تمام‌صفحه">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3"/></svg>
                </button>
                <dialog class="product-image-viewer" id="product-image-viewer" aria-label="نمایش تمام‌صفحه تصاویر محصول">
                    <div class="product-image-viewer-content">
                        <button class="product-image-viewer-close" id="close-product-image-viewer" type="button" aria-label="بستن نمایش تمام‌صفحه">×</button>
                        @if ($product->images->count() > 1)
                            <button class="product-image-viewer-nav product-image-viewer-previous" id="previous-product-image" type="button" aria-label="تصویر قبلی">‹</button>
                            <button class="product-image-viewer-nav product-image-viewer-next" id="next-product-image" type="button" aria-label="تصویر بعدی">›</button>
                        @endif
                        <img id="product-viewer-image" src="" alt="">
                        @if ($product->images->count() > 1)
                            <span class="product-image-viewer-count" id="product-image-viewer-count" aria-live="polite"></span>
                        @endif
                    </div>
                </dialog>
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
                <p class="detail-note">افزودن به سبد خرید موجودی را رزرو نمی‌کند؛ موجودی هنگام ثبت سفارش رزرو می‌شود.</p>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const mainProductImage = document.querySelector('#product-main-image');
        const galleryThumbnails = [...document.querySelectorAll('[data-gallery-image]')];
        const galleryItems = galleryThumbnails.length > 0
            ? galleryThumbnails.map((thumbnail) => ({ src: thumbnail.dataset.galleryImage, alt: thumbnail.dataset.galleryAlt }))
            : [{ src: mainProductImage.src, alt: mainProductImage.alt }];
        const imageViewer = document.querySelector('#product-image-viewer');
        const viewerImage = document.querySelector('#product-viewer-image');
        const viewerCount = document.querySelector('#product-image-viewer-count');
        let activeImageIndex = 0;

        function animateProductImage(image, direction) {
            const animationClass = direction > 0 ? 'product-gallery-animate-next' : 'product-gallery-animate-previous';

            image.classList.remove('product-gallery-animate-next', 'product-gallery-animate-previous');
            void image.offsetWidth;
            image.classList.add(animationClass);
            image.addEventListener('animationend', () => image.classList.remove(animationClass), { once: true });
        }

        function showProductImage(index, requestedDirection = null) {
            const previousImageIndex = activeImageIndex;
            const requestedDifference = index - previousImageIndex;
            let direction = requestedDirection ?? (Math.sign(requestedDifference) || 1);

            if (requestedDirection === null && Math.abs(requestedDifference) === galleryItems.length - 1) {
                direction *= -1;
            }

            activeImageIndex = (index + galleryItems.length) % galleryItems.length;
            const activeImage = galleryItems[activeImageIndex];
            mainProductImage.src = activeImage.src;
            mainProductImage.alt = activeImage.alt;
            viewerImage.src = activeImage.src;
            viewerImage.alt = activeImage.alt;

            if (activeImageIndex !== previousImageIndex) {
                animateProductImage(mainProductImage, direction);

                if (imageViewer.open) {
                    animateProductImage(viewerImage, direction);
                }
            }

            galleryThumbnails.forEach((thumbnail, thumbnailIndex) => {
                thumbnail.setAttribute('aria-pressed', String(thumbnailIndex === activeImageIndex));
            });

            if (viewerCount) {
                viewerCount.textContent = `${new Intl.NumberFormat('fa-IR').format(activeImageIndex + 1)} / ${new Intl.NumberFormat('fa-IR').format(galleryItems.length)}`;
            }
        }

        galleryThumbnails.forEach((thumbnail, index) => {
            thumbnail.addEventListener('click', () => showProductImage(index));
        });

        document.querySelector('#open-product-image-viewer').addEventListener('click', () => {
            showProductImage(activeImageIndex);
            imageViewer.showModal();
        });

        document.querySelector('#close-product-image-viewer').addEventListener('click', () => imageViewer.close());
        imageViewer.addEventListener('click', (event) => {
            if (event.target === imageViewer) {
                imageViewer.close();
            }
        });

        document.querySelector('#previous-product-image')?.addEventListener('click', () => showProductImage(activeImageIndex - 1, -1));
        document.querySelector('#next-product-image')?.addEventListener('click', () => showProductImage(activeImageIndex + 1, 1));

        let swipeStartX = null;
        const swipeTargets = [mainProductImage, viewerImage];

        swipeTargets.forEach((image) => {
            image.addEventListener('touchstart', (event) => {
                swipeStartX = event.changedTouches[0]?.clientX ?? null;
            }, { passive: true });

            image.addEventListener('touchend', (event) => {
                const swipeEndX = event.changedTouches[0]?.clientX;

                if (swipeStartX === null || swipeEndX === undefined || Math.abs(swipeEndX - swipeStartX) < 45) {
                    swipeStartX = null;

                    return;
                }

                const swipeDirection = swipeEndX < swipeStartX ? 1 : -1;
                showProductImage(activeImageIndex + swipeDirection, swipeDirection);
                swipeStartX = null;
            }, { passive: true });
        });

        const availableVariants = @js($availableVariants->map(fn ($variant) => [
            'id' => $variant->id,
            'size' => $variant->size,
            'colorName' => $variant->color_name,
            'stockQuantity' => $variant->availableStock(),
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
