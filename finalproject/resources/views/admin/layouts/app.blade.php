
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'لوحة التحكم') | WildGuard</title>

    {{-- Initialize Dark Mode Before Rendering --}}
    <script>
        try {
            if (localStorage.getItem('admin_theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (error) {
            // Use default light mode.
        }
    </script>

    {{-- Admin Assets --}}
    @vite([
        'resources/css/admin/dashboard.css',
        'resources/js/admin/layout.js'
    ])

    @stack('styles')

</head>

<body class="min-h-screen">

    {{-- Authentication Loading Screen --}}
    <div id="admin-loading"
         class="flex min-h-screen flex-col items-center
                justify-center gap-4">

        <div class="h-10 w-10 animate-spin rounded-full
                    border-4 border-border border-t-secondary">
        </div>

        <p id="admin-loading-message" class="text-muted">
            جارٍ التحقق من تسجيل الدخول…
        </p>

        <a href="{{ url('/admin/dashboard') }}"
           id="admin-retry"
           class="btn-primary"
           hidden>
            إعادة المحاولة
        </a>

    </div>

    {{-- Main Admin Layout --}}
    <div id="admin-shell" hidden>

        {{-- Mobile Sidebar Overlay --}}
        <button id="sidebar-overlay"
                type="button"
                class="sidebar-overlay"
                aria-label="إغلاق القائمة الجانبية"
                hidden>
        </button>

        {{-- Sidebar --}}
        @include('admin.partials.sidebar')

        {{-- Main Content Area --}}
        <div id="admin-main" class="admin-main">

            {{-- Header --}}
            @include('admin.partials.header')

            {{-- Page Content --}}
            <main class="flex-1 p-4 sm:p-6">

                @yield('content')

            </main>

            {{-- Footer --}}
            @include('admin.partials.footer')

        </div>

    </div>

    {{-- Page Specific JavaScript --}}
    @stack('scripts')

</body>

</html>
