@extends('layouts.store')

@section('title', 'سفارش ثبت شد | ویرگول')

@section('content')
    <div class="store-container checkout-page">
        <section class="order-confirmation">
            <span class="store-eyebrow">VIRGOOL · MENSWEAR</span>
            <h1>سفارش ثبت شد</h1>
            <p>پرداخت آنلاین هنوز فعال نیست. موجودی این سفارش برای ۱۵ دقیقه رزرو شده است.</p>
            <dl>
                <div><dt>شماره سفارش</dt><dd>{{ $order->order_number }}</dd></div>
                <div><dt>وضعیت پرداخت</dt><dd>{{ $order->payment_status === 'unpaid' ? 'پرداخت‌نشده' : $order->payment_status }}</dd></div>
                <div><dt>جمع کالاها</dt><dd>{{ number_format($order->subtotal_toman) }} تومان</dd></div>
                <div><dt>هزینه ارسال</dt><dd>{{ number_format($order->shipping_toman) }} تومان</dd></div>
                <div><dt>مبلغ نهایی</dt><dd>{{ number_format($order->total_toman) }} تومان</dd></div>
            </dl>
            <a class="store-button" href="{{ route('home') }}">بازگشت به فروشگاه</a>
        </section>
    </div>
@endsection
