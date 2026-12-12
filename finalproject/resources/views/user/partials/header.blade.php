@php
    $en = app()->getLocale() === 'en';
    $links = [
        [$en ? 'Home' : 'الرئيسية', route('user.home'), request()->routeIs('user.home'), 'shield-check'],
        [$en ? 'Encyclopedia' : 'الموسوعة', route('user.encyclopedia.index'), request()->routeIs('user.encyclopedia.*'), 'binoculars'],
        [$en ? 'AI identification' : 'التعرف الذكي', route('user.identification.index'), request()->routeIs('user.identification.*'), 'search'],
        [$en ? 'Reports' : 'البلاغات', route('user.reports.index'), request()->routeIs('user.reports.*'), 'clipboard-list'],
        [$en ? 'Store' : 'المتجر', route('user.store.index'), request()->routeIs('user.store.*'), 'shopping-bag'],
        [$en ? 'Donations' : 'التبرعات', route('user.donations.index'), request()->routeIs('user.donations.*'), 'hand-heart'],
        [$en ? 'Contact' : 'تواصل معنا', route('user.home') . '#contact', false, 'mail'],
    ];
@endphp
<header id="site-header" class="site-header">
    <div class="site-container masthead">
        <a href="{{ route('user.home') }}" class="brand-link" aria-label="WildGuard"><i data-lucide="shield-check"></i><span>WildGuard</span></a>
        <nav class="primary-navigation" aria-label="{{ $en ? 'Main navigation' : 'التنقّل الرئيسي' }}">
            @foreach ($links as [$label, $url, $active, $icon])
                <a href="{{ $url }}" class="nav-link" @if($active) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="header-utilities">
            <div class="desktop-language"><form method="post" action="{{ route('user.language', $en ? 'ar' : 'en') }}">@csrf
                <button type="submit" class="language-control" lang="{{ $en ? 'ar' : 'en' }}"><i data-lucide="languages" aria-hidden="true"></i>{{ $en ? 'العربية' : 'English' }}</button>
            </form></div>
            <button id="theme-toggle" type="button" class="header-icon" aria-label="{{ $en ? 'Toggle theme' : 'تغيير المظهر' }}">
                <i data-lucide="moon" class="size-5 dark:hidden"></i><i data-lucide="sun" class="hidden size-5 dark:block"></i>
            </button>
            <button type="button" id="store-bag" class="header-icon relative" aria-label="{{ $en ? 'Shopping cart' : 'سلة التسوق' }}" aria-haspopup="dialog" aria-controls="store-cart-drawer">
                <i data-lucide="shopping-bag"></i><span id="store-count" hidden></span>
            </button>
            @include('user.partials.notification-bell')
            <div id="guest-actions"><a href="{{ route('user.login') }}" class="nav-login">{{ $en ? 'Sign in' : 'تسجيل الدخول' }}</a></div>
            <div id="user-actions" hidden>
                <button id="account-toggle" type="button" class="header-icon" aria-label="{{ $en ? 'Account menu' : 'قائمة الحساب' }}" aria-expanded="false" aria-controls="account-menu">
                    <i data-lucide="user-round"></i><span id="header-user-name"></span>
                </button>
                <div id="account-menu" class="header-dropdown" hidden>
                    <p id="account-email" dir="ltr" class="break-all border-b border-border px-4 py-3 text-xs text-muted"></p>
                    <a href="{{ route('user.profile') }}" class="dropdown-link"><i data-lucide="user-round"></i>{{ $en ? 'Profile' : 'الملف الشخصي' }}</a>
                    <a href="{{ route('user.store.orders.index') }}" class="dropdown-link"><i data-lucide="package"></i>{{ $en ? 'My orders' : 'طلباتي' }}</a>
                    <a href="{{ route('user.donations.history') }}" class="dropdown-link"><i data-lucide="hand-heart"></i>{{ $en ? 'My donations' : 'تبرعاتي' }}</a>
                    <a href="{{ route('user.notifications') }}" class="dropdown-link"><i data-lucide="bell"></i>{{ $en ? 'Notifications' : 'الإشعارات' }}</a>
                    <button id="logout-button" type="button" class="dropdown-link text-danger"><i data-lucide="log-out"></i>{{ $en ? 'Sign out' : 'تسجيل الخروج' }}</button>
                </div>
            </div>
            <button id="mobile-menu-toggle" type="button" class="header-icon" aria-label="{{ $en ? 'Main menu' : 'القائمة الرئيسية' }}" aria-expanded="false" aria-controls="mobile-menu">
                <i data-lucide="menu"></i><i data-lucide="x"></i>
            </button>
        </div>
    </div>
    <nav id="mobile-menu" class="mobile-navigation" aria-label="{{ $en ? 'Main navigation' : 'التنقّل الرئيسي' }}" hidden>
        <div class="mobile-links">@foreach ($links as [$label, $url, $active, $icon])
                <a href="{{ $url }}" class="mobile-nav-link" @if($active) aria-current="page" @endif><i data-lucide="{{ $icon }}" aria-hidden="true"></i>{{ $label }}</a>
            @endforeach</div>
        <div class="mobile-preferences">
            <form method="post" action="{{ route('user.language', $en ? 'ar' : 'en') }}">@csrf
                <button type="submit" class="language-control" lang="{{ $en ? 'ar' : 'en' }}"><i data-lucide="languages" aria-hidden="true"></i>{{ $en ? 'العربية' : 'English' }}</button>
            </form>
            <div id="mobile-login"><a class="nav-login" href="{{ route('user.login') }}">{{ $en ? 'Sign in' : 'تسجيل الدخول' }}</a>
                <a href="{{ route('user.register') }}">{{ $en ? 'Register' : 'إنشاء حساب' }}</a></div>
        </div>
    </nav>
</header>
