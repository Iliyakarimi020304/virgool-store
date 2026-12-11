<header class="store-header">
    <div class="store-header-main">
        <a class="store-brand" href="{{ route('home') }}" aria-label="ویرگول، صفحه اصلی">
            <strong>ویرگول</strong>
            <span>VIRGOOL · MENSWEAR</span>
        </a>
        <form class="store-search" action="{{ route('home') }}" method="GET" role="search">
            <input name="q" type="search" value="{{ request('q') }}" placeholder="جستجو در پوشاک مردانه" aria-label="جستجو در محصولات">
            <button type="submit" aria-label="جستجو">⌕</button>
        </form>
        <div class="store-header-actions">
            <a class="store-action" href="{{ route('cart.index') }}" aria-label="سبد خرید">♧<span class="store-bag-count">{{ number_format(array_sum(session('cart', []))) }}</span></a>
        </div>
    </div>
    <nav class="store-nav" aria-label="دسته‌بندی محصولات">
        <div class="store-nav-inner">
            <a href="{{ route('home') }}" @class(['active' => !request('category')])>همه محصولات</a>
            <a href="{{ route('home', ['category' => 'رویه']) }}">رویه و اورشرت</a>
            <a href="{{ route('home', ['category' => 'بافت']) }}">بافت</a>
            <a href="{{ route('home', ['category' => 'پیراهن']) }}">پیراهن</a>
            <a href="{{ route('home', ['category' => 'شلوار']) }}">شلوار</a>
            <a href="{{ route('home') }}#style-guide">راهنمای استایل</a>
        </div>
    </nav>
</header>
