<header class="vg-header">
    <div class="vg-header-bar">
        <a class="vg-logo" href="{{ route('home') }}" aria-label="ویرگول، صفحه اصلی">
            <img src="{{ asset('images/virgool-logo.jpg') }}" alt="">
            <strong>ویرگول</strong>
        </a>

        <form class="vg-search" id="search" action="{{ route('home') }}#collection" method="GET" role="search" data-suggestions-url="{{ route('search.suggestions') }}">
            @if (request()->filled('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="vg-q" name="q" type="search" value="{{ request('q') }}" placeholder="دنبال چه لباسی می‌گردی؟" aria-label="جستجو در محصولات" aria-autocomplete="list" aria-controls="vg-search-suggestions" aria-expanded="false" autocomplete="off" maxlength="100">
            <div class="vg-search-suggestions" id="vg-search-suggestions" role="listbox" aria-label="پیشنهادهای جستجو" aria-live="polite" hidden></div>
        </form>

        <div class="vg-header-actions">
            @guest
                <a class="vg-account" href="{{ route('login') }}">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg>
                    <span>ورود / عضویت</span>
                </a>
            @else
                <details class="vg-account-group relative">
                    <summary class="vg-account list-none cursor-pointer" role="button" tabindex="0">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg>
                        <span>{{ auth()->user()->name ?: 'حساب کاربری' }}</span>
                    </summary>
                    <ul class="vg-account-menu">
                        <li><form method="POST" action="{{ route('logout') }}" class="w-full"><button type="submit" class="w-full py-2 text-left text-sm text-neutral-700 hover:bg-neutral-100">
                            {{ __('خروج از حساب') }}
                        </button></form></li>
                    </ul>
                </details>
            @endguest
            <a class="vg-cart" href="{{ route('cart.index') }}" aria-label="سبد خرید">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                <b>{{ number_format(array_sum(session('cart', []))) }}</b>
            </a>
        </div>
    </div>

    <nav class="vg-nav" aria-label="دسته‌بندی محصولات">
        <a href="{{ route('home', ['q' => request('q')]) }}#collection" @class(['is-active' => !request()->filled('category')])>همه محصولات</a>
        <details class="vg-mega">
            <summary @class(['is-active' => request()->filled('category')])>دسته‌بندی‌ها</summary>
            <div class="vg-mega-panel">
                <div class="vg-mega-intro">
                    <span>VIRGOOL / MENSWEAR</span>
                    <h2>انتخاب بعدی<br>از این‌جا شروع می‌شود.</h2>
                    <a href="{{ route('home') }}#collection">دیدن همه محصولات <span aria-hidden="true">←</span></a>
                </div>
                @foreach ($storeCategoryGroups as $groupName => $categoryGroup)
                    <section class="vg-mega-group" aria-labelledby="mega-group-{{ $loop->index }}">
                        <h3 id="mega-group-{{ $loop->index }}">
                            <a href="{{ route('home', ['category' => $groupName, 'q' => request('q')]) }}#collection">{{ $groupName }}</a>
                        </h3>
                        <div>
                            @foreach ($categoryGroup as $storeCategory)
                                <a href="{{ route('home', ['category' => $storeCategory->name, 'q' => request('q')]) }}#collection" @class(['is-active' => request('category') === $storeCategory->name])>{{ $storeCategory->name }}</a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </details>
        <a href="{{ route('home') }}#style-guide">راهنمای استایل</a>
    </nav>
</header>
@include('partials.bottom-nav', ['storeCategories' => $storeCategories, 'storeCategoryGroups' => $storeCategoryGroups])
