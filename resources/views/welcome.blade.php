@extends('layouts.store')

@section('title', 'ویرگول | پوشاک مردانه')

@section('content')
    <div class="store-container">
        <section class="store-hero" aria-labelledby="hero-title">
            <img src="https://images.unsplash.com/photo-1617137968427-85924c800a22?auto=format&fit=crop&w=1800&q=85" alt="استایل مردانه از مجموعه ویرگول" fetchpriority="high">
            <div class="store-hero-copy">
                <span class="store-eyebrow">ویرگول · پوشاک مردانه</span>
                <h1 id="hero-title">لباس‌هایی برای استایل خودت.</h1>
                <p>انتخاب‌هایی با الهام از اولد مانی و وینتیج؛ رنگ‌های هماهنگ، پارچه‌های خوش‌حس و فرم‌هایی که بارها می‌پوشی.</p>
                <a class="store-button" href="#collection">دیدن محصولات</a>
            </div>
        </section>

        <section class="store-section" aria-labelledby="categories-title">
            <div class="store-section-heading"><div><span class="store-eyebrow">انتخاب بر اساس استایل</span><h2 id="categories-title">دسته‌بندی محصولات</h2></div><p>برای پیدا کردن آیتم بعدی کمدت</p></div>
            <div class="category-grid">
                <a class="category-card" href="{{ route('home', ['category' => 'رویه']) }}"><img src="https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=700&q=80" alt="" loading="lazy"><span>رویه و اورشرت</span></a>
                <a class="category-card" href="{{ route('home', ['category' => 'بافت']) }}"><img src="https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?auto=format&fit=crop&w=700&q=80" alt="" loading="lazy"><span>بافت</span></a>
                <a class="category-card" href="{{ route('home', ['category' => 'پیراهن']) }}"><img src="https://images.unsplash.com/photo-1620012253295-c15a3eec61e8?auto=format&fit=crop&w=700&q=80" alt="" loading="lazy"><span>پیراهن</span></a>
                <a class="category-card" href="{{ route('home', ['category' => 'شلوار']) }}"><img src="https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=700&q=80" alt="" loading="lazy"><span>شلوار</span></a>
            </div>
        </section>

        <section class="installment-panel" aria-labelledby="installment-title">
            <div><h2 id="installment-title">خرید اقساطی با اسنپ‌پی</h2><p>امکان پرداخت اقساطی در مرحله پرداخت به فروشگاه اضافه می‌شود.</p></div>
            <span class="installment-mark">SNAPP PAY</span>
        </section>

        <section class="store-section" id="collection" aria-labelledby="collection-title">
            <div class="store-section-heading"><div><span class="store-eyebrow">تازه‌های ویرگول</span><h2 id="collection-title">محصولات مردانه</h2></div><p>@if (request('category')) دسته‌بندی: {{ request('category') }} @elseif (request('q')) نتایج جستجو برای «{{ request('q') }}» @else انتخاب‌هایی برای این فصل @endif</p></div>
            <div class="catalog-tools">
                <a class="catalog-chip {{ !request('category') ? 'active' : '' }}" href="{{ route('home') }}#collection">همه</a>
                <a class="catalog-chip {{ request('category') === 'رویه' ? 'active' : '' }}" href="{{ route('home', ['category' => 'رویه']) }}#collection">رویه</a>
                <a class="catalog-chip {{ request('category') === 'بافت' ? 'active' : '' }}" href="{{ route('home', ['category' => 'بافت']) }}#collection">بافت</a>
                <a class="catalog-chip {{ request('category') === 'پیراهن' ? 'active' : '' }}" href="{{ route('home', ['category' => 'پیراهن']) }}#collection">پیراهن</a>
                <a class="catalog-chip {{ request('category') === 'شلوار' ? 'active' : '' }}" href="{{ route('home', ['category' => 'شلوار']) }}#collection">شلوار</a>
            </div>
            @if ($products->count() > 0)
                <div class="product-grid">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                {{ $products->links() }}
            @else
                <div class="empty-products">محصولی با این مشخصات پیدا نشد. دسته‌بندی دیگری را امتحان کن.</div>
            @endif
        </section>

        <section class="store-section" id="style-guide" aria-labelledby="style-title">
            <div class="store-section-heading"><div><span class="store-eyebrow">از مجله ویرگول</span><h2 id="style-title">راهنمای استایل و نگهداری</h2></div><p>چند نکته برای انتخاب و مراقبت بهتر</p></div>
            <div class="journal-grid">
                <article class="journal-card"><img src="https://images.unsplash.com/photo-1618354691373-d851c5c3a990?auto=format&fit=crop&w=800&q=80" alt="ترکیب رنگ‌های خنثی در پوشاک مردانه" loading="lazy"><div class="journal-copy"><h3>چطور یک کمد کاربردی بسازیم؟</h3><p>رنگ‌هایی انتخاب کن که به‌سادگی کنار هم قرار می‌گیرند و چند استایل مختلف می‌سازند.</p></div></article>
                <article class="journal-card" id="size-help"><img src="https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=800&q=80" alt="انتخاب اندازه مناسب لباس" loading="lazy"><div class="journal-copy"><h3>انتخاب سایز مناسب</h3><p>اندازه لباس محبوبت را بگیر و با راهنمای سایز هر محصول مقایسه کن.</p></div></article>
                <article class="journal-card"><img src="https://images.unsplash.com/photo-1603252109303-2751441dd157?auto=format&fit=crop&w=800&q=80" alt="مراقبت از لباس‌های مردانه" loading="lazy"><div class="journal-copy"><h3>مراقبت از لباس‌های روزمره</h3><p>برچسب شستشو را بخوان و با توجه به جنس پارچه از لباس نگهداری کن.</p></div></article>
            </div>
        </section>

        <section class="store-section" id="faq" aria-labelledby="faq-title">
            <div class="store-section-heading"><div><span class="store-eyebrow">راهنمای خرید</span><h2 id="faq-title">سوالات پرتکرار</h2></div></div>
            <div class="faq-list">
                <details id="size-guide"><summary>چطور سایز مناسبم را انتخاب کنم؟</summary><p>راهنمای هر محصول را در صفحه همان محصول ببین و اندازه لباس مشابهی را که اندازه‌ات است با آن مقایسه کن.</p></details>
                <details><summary>آیا محصولات رنگ‌بندی و سایزبندی دارند؟</summary><p>رنگ‌ها و سایزهای قابل انتخاب در صفحه هر محصول نمایش داده می‌شوند.</p></details>
                <details><summary>چطور درباره سفارش سوال بپرسم؟</summary><p id="contact">راه‌های ارتباطی فروشگاه در این بخش پس از نهایی شدن اطلاعات تماس قرار می‌گیرند.</p></details>
            </div>
        </section>

        <section class="store-section" id="story" aria-label="درباره ویرگول">
            <div class="installment-panel"><div><h2>ویرگول؛ استایل روزمره با ریشه‌ای کلاسیک</h2><p>پوشاک مردانه با الهام از استایل اولد مانی، وینتیج و نئوکلاسیک.</p></div><span class="installment-mark">VIRGOOL</span></div>
        </section>
    </div>
@endsection
