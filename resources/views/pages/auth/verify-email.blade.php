@extends('layouts.store')

@section('title', 'تأیید ایمیل | ویرگول')

@section('content')
    <section class="store-container auth-page" aria-labelledby="auth-title">
        <div class="auth-card">
            <div class="auth-heading">
                <img src="{{ asset('images/virgool-logo.jpg') }}" alt="">
                <h1 id="auth-title">تأیید ایمیل</h1>
                <p>برای فعال‌سازی حساب، پیوندی را که به ایمیل <strong>{{ auth()->user()->email }}</strong> فرستادیم باز کن.</p>
            </div>

            @if (session('status') === 'verification-link-sent')
                <p class="auth-status" role="status">پیوند تأیید تازه‌ای برایت ایمیل شد.</p>
            @endif

            <div class="auth-form">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="auth-submit" type="submit">ارسال دوباره پیوند تأیید</button>
                </form>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="auth-secondary-submit" type="submit">خروج از حساب</button>
                </form>
            </div>
        </div>
    </section>
@endsection
