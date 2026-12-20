@extends('layouts.store')

@section('title', 'بازیابی رمز عبور | ویرگول')

@section('content')
    <section class="store-container auth-page" aria-labelledby="auth-title">
        <div class="auth-card">
            <a class="auth-home-link" href="{{ route('home') }}">بازگشت به فروشگاه</a>
            <div class="auth-heading">
                <h1 id="auth-title">بازیابی رمز عبور</h1>
                <p>ایمیل حساب کاربری‌ات را وارد کن تا لینک بازنشانی رمز برایت ارسال شود.</p>
            </div>
            @if (session('status'))
                <p class="auth-status" role="status">{{ session('status') }}</p>
            @endif
            <form class="auth-form" method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="auth-field">
                    <label for="email">ایمیل</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                    @error('email')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <button class="auth-submit" type="submit">ارسال لینک بازیابی</button>
            </form>
            <p class="auth-switch"><a href="{{ route('login') }}">بازگشت به ورود</a></p>
        </div>
    </section>
@endsection
