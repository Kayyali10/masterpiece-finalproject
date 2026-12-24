<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description"
        content="@yield('description', 'WildGuard منصة للتوعية بالحياة البرية والوقاية والسلامة في الأردن.')">
    <meta name="theme-color" content="#063B30">

    <title>@yield('title', 'الرئيسية') | WildGuard</title>

    <script>
        try {
            document.documentElement.classList.toggle(
                'dark', localStorage.getItem('user_theme') === 'dark'
            );
        } catch { }
    </script>

    @if(config('chatbot.enabled'))
        @vite('resources/css/user/chatbot.css')
    @endif
    @vite(['resources/css/user/app.css', 'resources/js/user/layout.js'])
    @stack('styles')
</head>

<body class="flex min-h-screen flex-col">
    <a class="wg-skip-link" href="#main-content">{{ app()->getLocale() === 'en' ? 'Skip to main content' : 'تجاوز إلى المحتوى الرئيسي' }}</a>
    @include('user.partials.header')

    <main id="main-content" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    @include('user.partials.footer')
    @include('user.store.partials.cart-drawer')

    @stack('scripts')

    @if(config('chatbot.enabled'))
        @include('user.partials.chatbot')
    @endif
</body>

</html>
