@extends('layouts.store')

@section('title', 'سبد خرید | ویرگول')

@section('content')
    <div class="store-container cart-page">
        <p class="breadcrumb"><a href="{{ route('home') }}">خانه</a>　/　سبد خرید</p>
        <div class="cart-heading">
            <div>
                <span class="store-eyebrow">VIRGOOL · MENSWEAR</span>
                <h1>سبد خرید</h1>
            </div>
            <a class="cart-continue" href="{{ route('home') }}">ادامه خرید</a>
        </div>

        @if (session('cart_status'))
            <p class="cart-message" role="status">{{ session('cart_status') }}</p>
        @endif

        @if ($errors->has('cart'))
            <p class="cart-message cart-message-error" role="alert">{{ $errors->first('cart') }}</p>
        @endif

        @if ($items === [])
            <div class="cart-empty">
                <p>سبد خریدت هنوز خالی است.</p>
                <a class="detail-add" href="{{ route('home') }}">دیدن محصولات</a>
            </div>
        @else
            <div class="cart-layout">
                <div class="cart-items">
                    @foreach ($items as $item)
                        @php
                            $variant = $item['variant'];
                            $product = $variant->product;
                            $imageUrl = $product->images->first()?->url() ?? $product->image_url;
                        @endphp
                        <article class="cart-item">
                            <div class="cart-item-photo">
                                @if ($imageUrl)
                                    @if ($product->is_published)
                                        <a href="{{ route('products.show', ['product' => $product->slug]) }}"><img src="{{ $imageUrl }}" alt="{{ $product->name }}"></a>
                                    @else
                                        <img src="{{ $imageUrl }}" alt="{{ $product->name }}">
                                    @endif
                                @endif
                            </div>
                            <div class="cart-item-details">
                                <h2>
                                    @if ($product->is_published)
                                        <a href="{{ route('products.show', ['product' => $product->slug]) }}">{{ $product->name }}</a>
                                    @else
                                        {{ $product->name }}
                                    @endif
                                </h2>
                                <p>{{ $product->category }} · سایز {{ $variant->size }} · {{ $variant->color_name }}</p>
                                <p class="cart-unit-price">{{ number_format($product->price_toman) }} تومان</p>

                                @if ($product->is_published && $variant->availableStock() > 0)
                                    <form class="cart-quantity-form" action="{{ route('cart.items.update', ['variantId' => $variant->id]) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <label for="quantity-{{ $variant->id }}">تعداد</label>
                                        <input id="quantity-{{ $variant->id }}" type="number" name="quantity" min="1" max="{{ $variant->availableStock() }}" value="{{ min($item['quantity'], $variant->availableStock()) }}" required>
                                        <button type="submit">به‌روزرسانی</button>
                                    </form>
                                    @if (! $item['isPurchasable'])
                                        <p class="cart-message-error">موجودی تغییر کرده؛ تعداد را با موجودی فعلی هماهنگ کن.</p>
                                    @endif
                                @else
                                    <p class="cart-message-error">این محصول در حال حاضر قابل خرید نیست.</p>
                                @endif

                                <form action="{{ route('cart.items.destroy', ['variantId' => $variant->id]) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button class="cart-remove" type="submit">حذف از سبد</button>
                                </form>
                            </div>
                            <p class="cart-line-total">
                                @if ($item['lineTotal'] !== null)
                                    {{ number_format($item['lineTotal']) }} تومان
                                @else
                                    نامعتبر برای خرید
                                @endif
                            </p>
                        </article>
                    @endforeach
                </div>

                <aside class="cart-summary">
                    <h2>خلاصه سبد خرید</h2>
                    <div><span>جمع کالاهای موجود</span><strong>{{ number_format($subtotal) }} تومان</strong></div>
                    <p>هزینه ارسال و پرداخت در مرحله سفارش محاسبه می‌شود. افزودن کالا به سبد، موجودی را رزرو نمی‌کند.</p>
                    @if ($canCheckout)
                        <a class="cart-checkout" href="{{ route('checkout.create') }}">ادامه برای ثبت سفارش</a>
                    @else
                        <p class="cart-message-error">برای ادامه، تعداد و موجودی کالاها را در سبد بررسی کن.</p>
                    @endif
                </aside>
            </div>
        @endif
    </div>
@endsection
