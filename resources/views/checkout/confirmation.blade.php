@extends('layouts.store')

@section('title', 'سفارش ثبت شد | ویرگول')

@section('content')
    <div class="store-container checkout-page">
        <section class="order-confirmation">
            <span class="store-eyebrow">VIRGOOL · MENSWEAR</span>
            <h1>سفارش ثبت شد</h1>
            <p>این سفارش هنوز پرداخت نشده است و موجودی کالاها رزرو نشده. پرداخت آنلاین در مرحله بعد اضافه می‌شود.</p>
            <dl>
                <div><dt>شماره سفارش</dt><dd>{{ $order->order_number }}</dd></div>
                <div><dt>وضعیت پرداخت</dt><dd>{{ $order->payment_status === 'unpaid' ? 'پرداخت‌نشده' : $order->payment_status }}</dd></div>
                <div><dt>جمع کالاها</dt><dd>{{ number_format($order->subtotal_toman) }} تومان</dd></div>
            </dl>
            <p class="checkout-note">هزینه ارسال هنوز محاسبه نشده است و پیش از پرداخت نهایی اعلام می‌شود.</p>
            <a class="store-button" href="{{ route('home') }}">بازگشت به فروشگاه</a>
        </section>
    </div>
@endsection
