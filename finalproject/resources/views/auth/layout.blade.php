<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme-key="{{ $themeKey }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | WildGuard</title>
    <script>
        try {
            document.documentElement.classList.toggle('dark', localStorage.getItem(document.documentElement.dataset.themeKey) === 'dark');
            document.documentElement.classList.toggle('motion-paused', localStorage.getItem('auth_motion_paused') === 'true');
        } catch {}
    </script>
    @vite($authEntry)
</head>
<body class="auth-page">
    <div class="auth-scene" aria-hidden="true">
        <img src="{{ asset('assets/shared/images/auth/auth-landscape-light.png') }}" alt="">
        @foreach([5, 18, 29, 73, 86, 95] as $position)
            <i data-lucide="leaf" style="--x: {{ $position }}%; --duration: {{ 27 + $loop->index * 3 }}s; --delay: -{{ 3 + $loop->index * 7 }}s; --size: {{ 11 + $loop->index % 3 * 3 }}px"></i>
        @endforeach
    </div>
    <header class="auth-header">
        <a href="{{ route('user.home') }}" class="auth-back"><i data-lucide="arrow-right"></i> الرئيسية</a>
        <a href="{{ route('user.home') }}" class="auth-brand" dir="ltr"><i data-lucide="shield-check"></i>WildGuard</a>
        <div class="auth-tools">
            <button type="button" id="auth-theme" aria-label="المظهر الداكن" title="المظهر الداكن"><i data-lucide="moon"></i><i data-lucide="sun"></i></button>
            <button type="button" id="auth-motion" aria-label="إيقاف حركة الأوراق" title="إيقاف حركة الأوراق"><i data-lucide="pause"></i><i data-lucide="play"></i></button>
        </div>
    </header>
    <main class="auth-main">
        <section class="auth-card @yield('card-class')" aria-labelledby="auth-title">
            @yield('content')
        </section>
    </main>
</body>
</html>
