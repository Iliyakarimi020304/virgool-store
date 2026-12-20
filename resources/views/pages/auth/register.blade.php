@extends('layouts.store')

@section('title', 'ساخت حساب کاربری | ویرگول')

@section('content')
    <section class="store-container auth-page" aria-labelledby="auth-title">
        <div class="auth-card">
            <a class="auth-home-link" href="{{ route('home') }}">بازگشت به فروشگاه</a>
            <div class="auth-heading">
                <h1 id="auth-title">به ویرگول خوش آمدی</h1>
            </div>

            <form class="auth-form" method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="auth-field">
                    <label for="name">نام و نام خانوادگی</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
                    @error('name')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="auth-field">
                    <label for="phone">شماره موبایل</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="۰۹۱۲۳۴۵۶۷۸۹" maxlength="20" required>
                    @error('phone')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="auth-field">
                    <label for="password">رمز عبور</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required>
                    @error('password')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="auth-field">
                    <label for="password_confirmation">تکرار رمز عبور</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
                <button class="auth-submit" type="submit">ساخت حساب</button>
            </form>

            <p class="auth-switch">قبلاً حساب ساخته‌ای؟ <a href="{{ route('login') }}">وارد شو</a></p>
        </div>
    </section>
@endsection
