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

    <div class="home-page">
        <div class="store-container home-container">
            @unless ($isFiltering)
                <section class="vg-hero" aria-labelledby="hero-title">
                    <div class="vg-hero-copy">
                        <span class="vg-comma" aria-hidden="true">،</span>
                        <h1 id="hero-title">انتخابی آرام،<br>ماندگار بپوش.</h1>
                        <p>پوشاک مردانه با دقت در فرم، رنگ و جزئیات؛ برای استایلی که بی‌نیاز از جلب توجه، خودش را نشان می‌دهد.</p>
                        <div class="vg-hero-actions">
                            <a class="vg-button" href="#collection">دیدن محصولات</a>
                            <a class="vg-link" href="#categories">دسته‌بندی‌ها</a>
                            @guest
                                <a class="vg-link vg-account-hero-link" href="{{ route('register') }}">ایجاد حساب کاربری</a>
                            @endguest
                        </div>
                    </div>
                    <div class="vg-hero-photo">
                        <img src="https://images.unsplash.com/photo-1617137968427-85924c800a22?auto=format&fit=crop&w=1400&q=88" alt="استایل مردانه از مجموعه ویرگول" fetchpriority="high">
                    </div>
                </section>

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
            @else
                <nav class="vg-chips" aria-label="فیلتر دسته‌بندی">
                    <a href="{{ route('home', ['q' => $searchTerm ?: null]) }}#collection">همه محصولات</a>
                    @foreach ($allCategories as $category)
                        <a href="{{ route('home', ['category' => $category->name, 'q' => $searchTerm ?: null]) }}#collection" @class(['is-active' => $selectedCategory === $category->name])>{{ $category->name }}</a>
                    @endforeach
                </nav>
            @endunless

            <section class="vg-section" id="collection" aria-labelledby="collection-title">
                <div class="vg-heading">
                    <h2 id="collection-title">
                        @if ($selectedCategory !== '') {{ $selectedCategory }}
                        @elseif ($searchTerm !== '') نتایج جست‌وجو برای «{{ $searchTerm }}»
                        @else محصولات این فصل @endif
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

            @unless ($isFiltering)
                <section class="vg-story" id="story" aria-labelledby="story-title">
                    <img src="https://images.unsplash.com/photo-1516257984-b1b4d707412e?auto=format&fit=crop&w=1200&q=85" alt="جزئیات استایل مردانه کلاسیک" loading="lazy">
                    <div id="style-guide">
                        <h2 id="story-title">کمتر انتخاب کن، دقیق‌تر.</h2>
                        <p>ویرگول برای ساختن کمدی از لباس‌های قابل‌اعتماد شکل گرفته؛ قطعه‌هایی که کنار هم می‌نشینند، بارها پوشیده می‌شوند و همچنان شخصیت خودشان را دارند.</p>
                        <a class="vg-link" href="#categories">دیدن دسته‌بندی‌ها</a>
                    </div>
                </section>
            @endunless
        </div>
    </div>
@endsection
