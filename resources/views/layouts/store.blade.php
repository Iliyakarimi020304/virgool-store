<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f3f2">
    <title>@yield('title', 'ویرگول | پوشاک مردانه')</title>
    <link rel="icon" href="{{ asset('images/virgool-favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/virgool-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="storefront">
    <div class="store-announcement">پوشاک مردانه ویرگول · ارسال به سراسر ایران</div>
    <x-store-header />
    <main class="store-main">
        @yield('content')
    </main>
    <x-store-footer />
    @stack('scripts')
</body>
</html>
