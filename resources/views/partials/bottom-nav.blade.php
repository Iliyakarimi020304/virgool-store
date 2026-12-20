<nav class="vg-tabbar" aria-label="ناوبری سریع">
    <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home') && !request()->filled('category') && !request()->filled('q')])>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11 12 4l8 7v9H4v-9Z"/><path d="M10 20v-6h4v6"/></svg>
        <span>خانه</span>
    </a>
    <details class="vg-tab-categories">
        <summary @class(['is-active' => request()->filled('category')])>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5"/><rect x="13.5" y="4" width="6.5" height="6.5"/><rect x="4" y="13.5" width="6.5" height="6.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5"/></svg>
            <span>دسته‌ها</span>
        </summary>
        <section class="vg-category-sheet" aria-labelledby="mobile-categories-title">
            <div class="vg-category-sheet-heading">
                <div>
                    <h2 id="mobile-categories-title">همه دسته‌بندی‌ها</h2>
                    <p>دسته موردنظرت را انتخاب کن.</p>
                </div>
                <button class="vg-category-sheet-close" type="button" onclick="this.closest('details').open = false">بستن</button>
            </div>
            <a class="vg-category-all" href="{{ route('home', ['q' => request('q')]) }}#collection">همه محصولات</a>
            <div class="vg-sheet-groups">
                @foreach ($storeCategoryGroups as $groupName => $categoryGroup)
                    <section class="vg-sheet-group" aria-labelledby="mobile-category-group-{{ $loop->index }}">
                        <h3 id="mobile-category-group-{{ $loop->index }}">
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
        </section>
    </details>
    <a href="#search" onclick="var q=document.getElementById('vg-q'); if (q) { q.focus(); }">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <span>جستجو</span>
    </a>
    <a href="{{ route('cart.index') }}" @class(['is-active' => request()->routeIs('cart.*')])>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
        <span>سبد خرید</span>
        @if (array_sum(session('cart', [])) > 0)
            <b>{{ number_format(array_sum(session('cart', []))) }}</b>
        @endif
    </a>
</nav>
