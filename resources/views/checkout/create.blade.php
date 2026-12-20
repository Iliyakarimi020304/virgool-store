@extends('layouts.store')

@section('title', 'ثبت سفارش | ویرگول')

@section('content')
    <div class="store-container checkout-page">
        <p class="breadcrumb"><a href="{{ route('home') }}">خانه</a>　/　<a href="{{ route('cart.index') }}">سبد خرید</a>　/　ثبت سفارش</p>
        <div class="cart-heading">
            <div>
                <span class="store-eyebrow">VIRGOOL · MENSWEAR</span>
                <h1>اطلاعات ارسال</h1>
            </div>
        </div>

        @if ($errors->has('cart'))
            <p class="cart-message cart-message-error" role="alert">{{ $errors->first('cart') }} <a href="{{ route('cart.index') }}">بازگشت به سبد خرید</a></p>
        @endif

        <div class="checkout-layout">
            <form class="checkout-form" action="{{ route('checkout.store') }}" method="POST">
                @csrf
                <h2>گیرنده سفارش</h2>
                <div class="checkout-fields">
                    <div class="checkout-field">
                        <label for="recipient_name">نام و نام خانوادگی</label>
                        <input id="recipient_name" name="recipient_name" value="{{ old('recipient_name') }}" autocomplete="name" required>
                        @error('recipient_name') <span class="checkout-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="checkout-field">
                        <label for="recipient_phone">شماره تماس</label>
                        <input id="recipient_phone" name="recipient_phone" type="tel" value="{{ old('recipient_phone') }}" autocomplete="tel" required>
                        @error('recipient_phone') <span class="checkout-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="checkout-field">
                        <label for="province">استان</label>
                        <input id="province" name="province" value="{{ old('province') }}" autocomplete="address-level1" required>
                        @error('province') <span class="checkout-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="checkout-field">
                        <label for="city">شهر</label>
                        <input id="city" name="city" value="{{ old('city') }}" autocomplete="address-level2" required>
                        @error('city') <span class="checkout-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="checkout-field checkout-field-wide">
                        <label for="shipping_address">نشانی کامل</label>
                        <textarea id="shipping_address" name="shipping_address" rows="4" autocomplete="street-address" required>{{ old('shipping_address') }}</textarea>
                        @error('shipping_address') <span class="checkout-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="checkout-field">
                        <label for="postal_code">کد پستی (اختیاری)</label>
                        <input id="postal_code" name="postal_code" value="{{ old('postal_code') }}" autocomplete="postal-code">
                        @error('postal_code') <span class="checkout-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <button class="detail-add" type="submit">ثبت سفارش</button>
                <p class="checkout-note">درگاه پرداخت هنوز فعال نیست؛ این مرحله فقط یک سفارش پرداخت‌نشده ثبت می‌کند.</p>
            </form>

            <aside class="checkout-summary">
                <h2>مرور سفارش</h2>
                @foreach ($items as $item)
                    @php
                        $variant = $item['variant'];
                        $product = $variant->product;
                        $imageUrl = $product->images->first()?->url() ?? $product->image_url;
                    @endphp
                    <div class="checkout-line">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $product->name }}">
                        @endif
                        <div>
                            <strong>{{ $product->name }}</strong>
                            <span>سایز {{ $variant->size }} · {{ $variant->color_name }} · تعداد {{ $item['quantity'] }}</span>
                            <span>{{ number_format($item['unitPrice']) }} تومان برای هر عدد</span>
                        </div>
                        <b>{{ number_format($item['lineTotal']) }} تومان</b>
                    </div>
                @endforeach
                <div class="checkout-total"><span>جمع کالاها</span><strong>{{ number_format($subtotal) }} تومان</strong></div>
                <div class="checkout-total"><span>هزینه ارسال</span><strong>{{ number_format($shippingToman) }} تومان</strong></div>
                <div class="checkout-total"><span>مبلغ نهایی</span><strong>{{ number_format($total) }} تومان</strong></div>
                <p>قیمت کالاها از فهرست فعلی محصولات خوانده شده‌اند. هزینه ارسال ثابت است.</p>
            </aside>
        </div>
    </div>
@endsection
