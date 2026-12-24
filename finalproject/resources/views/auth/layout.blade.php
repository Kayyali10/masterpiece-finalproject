@php
    $en = request()->cookie('user_locale') === 'en';
    $admin = $themeKey === 'admin_theme';
@endphp
<!DOCTYPE html>
<html lang="{{ $en ? 'en' : 'ar' }}" dir="{{ $en ? 'ltr' : 'rtl' }}" data-theme-key="{{ $themeKey }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @stack('auth-meta')
    <title>@yield('title') | WildGuard</title>
    <script>
        try { document.documentElement.classList.toggle('dark', localStorage.getItem(document.documentElement.dataset.themeKey) === 'dark'); } catch {}
    </script>
    @vite($authEntry)
</head>
<body class="auth-page">
    <a class="wg-skip-link" href="#main-content">{{ $en ? 'Skip to main content' : 'تجاوز إلى المحتوى الرئيسي' }}</a>
    <main id="main-content" class="auth-shell" tabindex="-1">
        <div class="auth-main">
            <header class="auth-header">
                <a href="{{ route('user.home') }}" class="auth-brand" dir="ltr"><i data-lucide="shield-check"></i>WildGuard</a>
                <div class="auth-tools">
                    <form action="{{ route('user.language', $en ? 'ar' : 'en') }}" method="POST">@csrf
                        <button type="submit" lang="{{ $en ? 'ar' : 'en' }}">{{ $en ? 'العربية' : 'English' }}</button>
                    </form>
                    <button type="button" id="auth-theme" aria-label="{{ $en ? 'Dark theme' : 'المظهر الداكن' }}"><i data-lucide="moon"></i><i data-lucide="sun"></i></button>
                </div>
            </header>
            <section class="auth-card @yield('card-class')" aria-labelledby="auth-title"><span class="auth-symbol" aria-hidden="true"><i data-lucide="{{ $admin ? 'shield-check' : (request()->routeIs('user.register') ? 'user-plus' : 'log-in') }}"></i></span>
                @yield('content')
            </section>
            <a href="{{ route('user.home') }}" class="auth-back"><i data-lucide="arrow-right"></i>{{ $en ? 'Back to home' : 'العودة إلى الرئيسية' }}</a>
        </div>
        @include('auth.showcase')
    </main>
</body>
</html>
