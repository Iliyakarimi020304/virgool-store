@extends('layouts.store')

@section('title', 'تعیین رمز عبور جدید | ویرگول')

@section('content')
    <section class="store-container auth-page" aria-labelledby="auth-title">
        <div class="auth-card">
            <div class="auth-heading">
                <h1 id="auth-title">تعیین رمز عبور جدید</h1>
                <p>یک رمز تازه برای حساب کاربری‌ات انتخاب کن.</p>
            </div>
            @if (session('status'))
                <p class="auth-status" role="status">{{ session('status') }}</p>
            @endif
            <form class="auth-form" method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ request()->route('token') }}">
                <div class="auth-field">
                    <label for="email">ایمیل</label>
                    <input id="email" name="email" type="email" value="{{ old('email', request('email')) }}" autocomplete="email" required autofocus>
                    @error('email')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="auth-field">
                    <label for="password">رمز عبور جدید</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required>
                    @error('password')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="auth-field">
                    <label for="password_confirmation">تکرار رمز عبور جدید</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
                <button class="auth-submit" type="submit">ذخیره رمز عبور</button>
            </form>
        </div>
    </section>
@endsection
