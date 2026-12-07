
<header class="admin-header">

    {{-- Left Section --}}
    <div class="flex min-w-0 flex-1 items-center gap-3">

        {{-- Sidebar Toggle --}}
        <button id="sidebar-toggle"
                type="button"
                class="header-button"
                aria-label="فتح أو إغلاق القائمة الجانبية"
                aria-controls="admin-sidebar"
                aria-expanded="false">

            <i data-lucide="menu" class="h-5 w-5"></i>

        </button>

        <nav class="header-location" aria-label="مسار الصفحة">
            <a href="{{ url('admin/dashboard') }}">الإدارة</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">@yield('title')</span>
        </nav>

        {{-- Menu Search --}}
        <div class="relative hidden w-full max-w-md md:block">

            <i data-lucide="search"
               class="pointer-events-none absolute start-3
                      top-1/2 h-5 w-5 -translate-y-1/2
                      text-muted">
            </i>

            <input type="search"
                   id="menu-search"
                   placeholder="ابحث في القائمة…"
                   aria-label="البحث في قائمة التنقل"
                   autocomplete="off"
                   class="form-input ps-11">

        </div>

    </div>

    {{-- Right Section --}}
    <div class="flex shrink-0 items-center gap-2 sm:gap-3">

        {{-- Dark Mode --}}
        <button id="theme-toggle"
                type="button"
                class="header-button"
                aria-label="تبديل الوضع الداكن"
                aria-pressed="false">

            <i data-lucide="moon"
               class="h-5 w-5 dark:hidden">
            </i>

            <i data-lucide="sun"
               class="hidden h-5 w-5 dark:block">
            </i>

        </button>

        {{-- Notifications --}}
@include('admin.partials.notifications')

        {{-- Account Dropdown --}}
        <details id="admin-dropdown" class="relative">

            <summary class="flex cursor-pointer list-none
                            items-center gap-3 rounded-xl p-1">

                {{-- Admin Avatar --}}
                <div id="admin-avatar"
                     class="flex h-10 w-10 shrink-0 items-center
                            justify-center rounded-full bg-accent
                            font-semibold text-primary">

                    م

                </div>

                {{-- Admin Name --}}
                <span id="header-admin-name"
                      class="hidden max-w-32 truncate
                             text-sm font-medium text-heading
                             lg:block">

                    مدير النظام

                </span>

                <i data-lucide="chevron-down"
                   class="h-4 w-4 text-muted">
                </i>

            </summary>

            {{-- Dropdown Content --}}
            <div class="account-dropdown">

                <div class="border-b border-border px-4 py-4">

                    <p id="dropdown-admin-name"
                       class="truncate font-semibold text-heading">

                        مدير النظام

                    </p>

                    <p id="dropdown-admin-email" dir="ltr"
                       class="mt-1 truncate text-right text-xs text-muted">
                    </p>

                    <p class="mt-2 text-xs font-medium text-secondary">
                        مدير النظام
                    </p>

                </div>

                <div class="p-2">

                    <button id="logout-button"
                            type="button"
                            class="flex w-full items-center gap-3
                                   rounded-lg px-3 py-3 text-sm
                                   font-medium text-danger
                                   hover:bg-red-50 dark:hover:bg-red-950">

                        <i data-lucide="log-out" class="h-5 w-5 -scale-x-100"></i>

                        تسجيل الخروج

                    </button>

                </div>

            </div>

        </details>

    </div>

</header>
