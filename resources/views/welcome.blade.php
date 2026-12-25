@extends('layouts.store')

@section('title', 'ویرگول | پوشاک مردانه')

@section('content')
    @php
        $isFiltering = $selectedCategory !== '' || $searchTerm !== '';
        $featuredCategories = $showAllCategories ? $allCategories : $categories->take(4);
        $installments = config('store.installments_enabled', false);
        $categoryFallbackImage = fn ($name) => match ($name) {
            'رویه' => 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=900&q=85',
            'بافت' => 'https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?auto=format&fit=crop&w=900&q=85',
            'پیراهن' => 'https://images.unsplash.com/photo-1620012253295-c15a3eec61e8?auto=format&fit=crop&w=900&q=85',
            'شلوار' => 'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=900&q=85',
            default => 'https://images.unsplash.com/photo-1617137968427-85924c800a22?auto=format&fit=crop&w=900&q=85',
        };
    @endphp

    @php
        $heroImages = HeroImage::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($image) => [
                'url' => $image->url,
                'alt_text' => $image->alt_text,
            ])->all();
    @endphp

    <div class="home-page">
        <div class="store-container home-container">
            <!-- Hero Section with Slideshow -->
            <section class="vg-hero vg-hero-slideshow" aria-labelledby="hero-title">
                <div class="vg-hero-copy">
                    <span class="vg-comma" aria-hidden="true">،</span>
                    <h1 id="hero-title">انتخابی آرام،<br>ماندگار بپوش.</h1>
                    <p>پوشاک مردانه با دقت در فرم، رنگ و جزئیات؛ برای استایلی که بی‌نیاز از جلب_attention اش، خودش را نشان می‌دهد.</p>
                    <div class="vg-hero-actions">
                        <a class="vg-button" href="#collection">دیدن محصولات</a>
                        <a class="vg-link" href="#categories">دسته‌بندی‌ها</a>
                    </div>
                </div>
                <div class="vg-hero-photo slideshow-container">
                    <!-- Slideshow images -->
                    @foreach ($heroImages as $index => $image)
                        <div class="my-slides fade">
                            <img src="{{ $image['url'] }}" alt="{{ $image['alt_text'] ?? 'استایل مردانه از مجموعه ویرگول' }}" style="width:100%">
                        </div>
                    @endforeach

                    <!-- Next/prev buttons -->
                    <a class="vg-button vg-hero-nav prev" aria-label="پس slide">&#10094;</a>
                    <a class="vg-button vg-hero-nav next" aria-label="قب slide">&#10095;</a>
                </div>

                <!-- Dots/bullets -->
                <div style="text-align:center;position:absolute;bottom:8px;width:100%;">
                    @php $slideCount = count($heroImages); @endphp
                    @for ($i = 0; $i < $slideCount; $i++)
                        <span class="dot" onclick="currentSlide({{ $i + 1 }})"></span>
                    @endfor
                </div>
            </section>

            <!-- Improved Categories Section -->
            <section class="vg-section" id="categories" aria-labelledby="categories-title">
                <div class="vg-heading">
                    <h2 id="categories-title">دسته‌بندی‌ها</h2>
                    <p>از لباس روزمره تا لایه‌های شاخص</p>
                    @if ($allCategories->count() > 4)
                        <a class="vg-link" href="{{ $showAllCategories ? route('home') : route('home', ['categories' => 'all']) }}#categories">
                            {{ $showAllCategories ? 'نمایش دسته‌های منتخب' : 'مشاهده همه دسته‌بندی‌ها' }}
                        </a>
                    @endif
                </div>
                <div @class(['category-grid', 'category-grid-all' => $showAllCategories])>
                    @foreach ($featuredCategories as $category)
                        <a class="category-card" href="{{ route('home', ['category' => $category->name, 'q' => $searchTerm ?: null]) }}#collection">
                            <img src="{{ $category->imageUrl() ?? $categoryFallbackImage($category->name) }}" alt="" loading="lazy">
                            <span class="category-card-title">{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- Enhanced Products Section -->
            <section class="vg-section" id="collection" aria-labelledby="collection-title">
                <div class="vg-heading">
                    <h2 id="collection-title">
                        @if ($selectedCategory !== '') {{ $selectedCategory }}
                        @elseif ($searchTerm !== '') نتایج جست‌وجو برای «{{ $searchTerm }}»
                        @else پرفروش ترین ها @endif
                    </h2>
                    @if ($isFiltering)
                        <a class="vg-link" href="{{ route('home') }}">نمایش همه محصولات</a>
                    @endif
                </div>
                @if ($products->count() > 0)
                    <div class="product-grid">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    {{ $products->links() }}
                @else
                    <div class="empty-products">محصولی با این مشخصات پیدا نشد. دسته‌بندی یا عبارت دیگری را امتحان کن، یا همه محصولات را ببین.</div>
                @endif
            </section>

            @if ($installments)
                <section class="vg-steps" aria-labelledby="installment-title">
                    <h2 id="installment-title">چطور قسطی بخرم؟</h2>
                    <ol>
                        <li><b>انتخاب کن</b><span>محصولت را به سبد خرید اضافه کن.</span></li>
                        <li><b>روش پرداخت</b><span>در مرحله پرداخت، اسنپ‌پی یا ترب‌پی را انتخاب کن.</span></li>
                        <li><b>تحویل بگیر</b><span>بسته را دریافت کن و هزینه را به‌مرور پرداخت کن.</span></li>
                    </ol>
                </section>
            @endif
        </div>
    </div>
@endsection

<!-- Upgraded Hero CSS -->
<style>
.vg-hero-upgraded {
    position: relative;
    margin-bottom: clamp(48px, 8vw, 120px);
    overflow: hidden;
}

.vg-hero-upgraded .vg-hero-copy {
    position: relative;
    z-index: 2;
    padding: clamp(40px, 8vw, 80px);
    max-width: 620px;
}

.vg-hero-upgraded .vg-comma {
    position: absolute;
    top: clamp(24px, 4vw, 40px);
    inset-inline-end: clamp(24px, 4vw, 40px);
    color: var(--v-silver);
    font-size: clamp(260px, 40vw, 560px);
    font-weight: 800;
    line-height: 1;
    pointer-events: none;
}

.vg-hero-upgraded .vg-hero h1 {
    margin: clamp(24px, 0) 0 clamp(16px) 0;
    font-size: clamp(42px, 6vw, 58px);
    line-height: 1.3;
    font-weight: 800;
}

.vg-hero-upgraded .vg-hero p {
    max-width: 100%;
    margin: 0 0 clamp(20px) 0;
    font-size: clamp(14px, 2.5vw, 16px);
    line-height: 2;
}

.vg-hero-upgraded .vg-hero-actions {
    margin-top: clamp(24px, 0);
    display: flex;
    flex-wrap: wrap;
    gap: clamp(12px, 2vw, 16px);
}

@media (max-width: 850px) {
    .vg-hero-upgraded {
        margin-bottom: clamp(40px, 10vw, 80px);
    }
    .vg-hero-upgraded .vg-comma {
        display: none;
    }
    .vg-hero-upgraded .vg-hero-copy {
        padding: clamp(32px, 10vw, 56px);
    }
    .vg-hero-upgraded .vg-hero h1 {
        font-size: clamp(36px, 8vw, 52px);
    }
    .vg-hero-upgraded .vg-hero p {
        font-size: clamp(13px, 3vw, 15px);
    }
    .vg-hero-upgraded .vg-hero-actions {
        justify-content: center;
    }
}
</style>

<!-- Category Grid CSS Upgrade -->
<style>
.category-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 18px;
}

.category-card {
    position: relative;
    min-height: 280px;
    padding: 18px;
    display: flex;
    align-items: end;
    overflow: hidden;
    border-radius: 14px;
    background: #dedede;
    transition: transform .2s, box-shadow .2s;
}

.category-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 35px #00000020;
}

.category-card::before {
    position: absolute;
    inset: 0;
    background: linear-gradient(0deg, rgba(18,18,18,.88), transparent 62%);
    content: '';
}

.category-card img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .4s;
}

.category-card:hover img {
    transform: scale(1.04);
}

.category-card-title {
    position: relative;
    z-index: 1;
    font-size: 20px;
    font-weight: 800;
    color: #fff;
}

@media (max-width: 850px) {
    .category-grid {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
    }
    .category-card {
        min-height: 220px;
        padding: 12px;
    }
    .category-card-title {
        font-size: 16px;
    }
}

@media (max-width: 600px) {
    .category-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .category-card {
        min-height: 180px;
        padding: 8px;
    }
}
</style>

<!-- Products Grid Responsive CSS -->
<style>
.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 24px 15px;
}

.product-card {
    background: var(--store-white);
    border-radius: 12px;
    overflow: hidden;
    transition: transform .2s, box-shadow .2s;
    height: 100%;
}

.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 35px #0000001a;
}

.product-image {
    position: relative;
    aspect-ratio: .79;
    overflow: hidden;
    background: var(--store-subtle);
}

.product-image img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    transition: transform .45s;
}

.product-card:hover .product-image img {
    transform: scale(1.035);
}

.product-info {
    padding: 12px 2px 0;
}

.product-name {
    margin: 0;
    font-size: 13px;
    font-weight: 500;
}

.product-meta {
    margin-top: 7px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 7px;
    color: var(--store-muted);
    font-size: 10px;
}

.product-price {
    color: var(--store-ink);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

@media (max-width: 850px) {
    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 18px 12px;
    }
}

@media (max-width: 600px) {
    .product-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    .product-card {
        border-radius: 8px;
    }
}
</style>
<script>
let slideIndex = 1;
showSlides(slideIndex);

function plusSlides(n) {
  showSlides(slideIndex += n);
}

function currentSlide(n) {
  showSlides(slideIndex = n);
}

function showSlides(n) {
  let i;
  let slides = document.getElementsByClassName("my-slides");
  let dots = document.getElementsByClassName("dot");
  if (n > slides.length) {slideIndex = 1}
  if (n < 1) {slideIndex = slides.length}
  for (i = 0; i < slides.length; i++) {
    slides[i].style.display = "none";
  }
  for (i = 0; i < dots.length; i++) {
    dots[i].className = dots[i].className.replace(" active", "");
  }
  slides[slideIndex-1].style.display = "block";
  dots[slideIndex-1].className += " active";
}

// Next/prev controls
function plusSlides(n) {
  showSlides(slideIndex += n);
}

// Thumbnail image controls
function currentSlide(n) {
  showSlides(slideIndex = n);
}
</script>
