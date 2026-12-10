@php
    $isHome = request()->routeIs('user.home');
    $links = [
        ['label' => 'الرئيسية', 'url' => route('user.home')],
        ['label' => 'الموسوعة', 'url' => route('user.encyclopedia.index')],
        ['label' => 'التعرف الذكي', 'url' => route('user.identification.index')],
        ['label' => 'البلاغات', 'url' => route('user.reports.index')],
        ['label' => 'المتجر', 'url' => route('user.store.index')],
        ['label' => 'التبرعات', 'url' => route('user.donations.index')],
        ['label' => 'تواصل معنا', 'url' => route('user.home') . '#contact'],
    ];
@endphp

<header id="site-header" class="site-header {{ $isHome ? 'header-transparent' : 'header-solid' }}">
    <div class="site-container flex h-20 items-center justify-between gap-1 sm:gap-5">
        <a href="{{ route('user.home') }}" class="flex shrink-0 items-center gap-2">
            <i data-lucide="shield-check" class="size-9"></i>
            <span class="max-[480px]:sr-only font-english text-2xl font-bold">WildGuard</span>
        </a>

        <nav class="hidden items-center gap-5 xl:flex" aria-label="القائمة الرئيسية">
            @foreach($links as $link)
                <a href="{{ $link['url'] }}" class="nav-link">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1 sm:gap-3">
            <button id="theme-toggle" type="button" class="header-icon" aria-label="تغيير المظهر">
                <i data-lucide="moon" class="size-5 dark:hidden"></i>
                <i data-lucide="sun" class="hidden size-5 dark:block"></i>
            </button>

            <button type="button" id="store-bag" class="header-icon relative" aria-label="سلة التسوق"
                aria-haspopup="dialog" aria-controls="store-cart-drawer">
                <i data-lucide="shopping-bag" class="size-5"></i><span id="store-count" hidden></span>
            </button>

            @include('user.partials.notification-bell')
            <div id="guest-actions">
                <a href="{{ route('user.login') }}" class="btn-accent hidden sm:inline-flex">
                    تسجيل الدخول
                </a>
            </div>

            <div id="user-actions" class="relative" hidden>
                <button id="account-toggle" type="button" class="flex items-center gap-2" aria-expanded="false"
                    aria-controls="account-menu">
                    <span class="account-avatar">
                        <i data-lucide="user-round" class="size-5"></i>
                    </span>
                    <span id="header-user-name" class="hidden max-w-28 truncate text-sm font-semibold sm:block"></span>
                    <i data-lucide="chevron-down" class="hidden size-4 sm:block"></i>
                </button>

                <div id="account-menu" class="header-dropdown" hidden>
                    <p id="account-email" dir="ltr"
                        class="break-all border-b border-border px-4 py-3 text-xs text-muted"></p>

                    <a href="{{ route('user.profile') }}" class="dropdown-link">
                        <i data-lucide="user-round" class="size-4"></i>
                        الملف الشخصي
                    </a>

                    <a href="{{ route('user.store.orders.index') }}" class="dropdown-link"><i data-lucide="package"
                            class="size-4"></i>طلباتي</a>
                            
                    <a href="{{ route('user.donations.history') }}" class="dropdown-link">
                        <i data-lucide="hand-heart" class="size-4"></i>
                        تبرعاتي
                    </a>

                    <a href="{{ route('user.notifications') }}" class="dropdown-link">
                        <i data-lucide="bell" class="size-4"></i>
                        الإشعارات
                    </a>

                    <button id="logout-button" type="button" class="dropdown-link text-danger">
                        <i data-lucide="log-out" class="size-4"></i>
                        تسجيل الخروج
                    </button>
                </div>
            </div>

            <button id="mobile-menu-toggle" type="button" class="header-icon xl:hidden" aria-label="القائمة"
                aria-expanded="false" aria-controls="mobile-menu">
                <i data-lucide="menu" class="size-6"></i>
            </button>
        </div>
    </div>

    <nav id="mobile-menu" class="mobile-navigation xl:hidden" aria-label="قائمة الموبايل" hidden>
        @foreach($links as $link)
            <a href="{{ $link['url'] }}" class="mobile-nav-link">{{ $link['label'] }}</a>
        @endforeach

        <a id="mobile-login" href="{{ route('user.login') }}" class="btn-primary mt-4">
            تسجيل الدخول
        </a>
    </nav>
</header>