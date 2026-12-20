@extends('layouts.store')

@section('title', 'ورود به حساب | ویرگول')

@section('content')
    <section class="store-container auth-page" aria-labelledby="auth-title">
        <div class="auth-card">
            <a class="auth-home-link" href="{{ route('home') }}">بازگشت به فروشگاه</a>
            <div class="auth-heading">
                <h1 id="auth-title">ورود به حساب کاربری</h1>
                <p>با شماره موبایل و رمز عبور وارد حساب ویرگول شو.</p>
            </div>

            @if (session('status'))
                <p class="auth-status" role="status">{{ session('status') }}</p>
            @endif

            <form class="auth-form" method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="auth-field">
                    <label for="phone">شماره موبایل</label>
                    <input id="phone" name="phone" type="text" inputmode="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="۰۹۱۲۳۴۵۶۷۸۹" required autofocus>
                    <p class="auth-hint">حساب‌های قدیمی را فعلاً می‌توانی با ایمیل ثبت‌شده وارد کنی.</p>
                    @error('phone')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="auth-field">
                    <div class="auth-field-heading">
                        <label for="password">رمز عبور</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}">بازیابی رمز حساب‌های قدیمی</a>
                        @endif
                    </div>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    @error('password')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <label class="auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> مرا به خاطر بسپار</label>
                <button class="auth-submit" type="submit">ورود</button>
            </form>

            <p class="auth-switch">حساب کاربری نداری؟ <a href="{{ route('register') }}">ثبت‌نام کن</a></p>
        </div>
    </section>
@endsection
