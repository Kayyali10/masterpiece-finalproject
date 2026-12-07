
@extends('admin.layouts.app')

@section('title', 'لوحة التحكم')

@section('content')

    {{-- =========================================
         Page Heading
    ========================================= --}}

    <div class="mb-6 flex flex-wrap items-center
                justify-between gap-4">

        <div>

            <h1 class="text-2xl font-semibold
                       text-heading sm:text-3xl">

                نظرة عامة

            </h1>

            <p id="welcome-message"
               class="mt-2 text-sm text-muted">

                مرحبًا بعودتك، مدير النظام.

            </p>

        </div>

        <div class="flex items-center gap-2
                    text-sm text-muted">

            <i data-lucide="calendar"
               class="h-4 w-4"></i>

            <span>{{ now()->locale('ar_JO')->translatedFormat('j F Y') }}</span>

        </div>

    </div>


    {{-- =========================================
         Statistics Cards
    ========================================= --}}

    @php

        $statisticsCards = [

            [
                'id' => 'total-users',
                'label' => 'إجمالي المستخدمين',
                'icon' => 'users',
                'detail' => 'users-detail',
            ],

            [
                'id' => 'total-creature-reports',
                'label' => 'بلاغات الكائنات',
                'icon' => 'clipboard-list',
                'detail' => 'creature-reports-detail',
            ],

            [
                'id' => 'total-bite-reports',
                'label' => 'بلاغات اللدغات',
                'icon' => 'heart-pulse',
                'detail' => 'bite-reports-detail',
            ],

            [
                'id' => 'total-donations',
                'label' => 'عمليات التبرع',
                'icon' => 'hand-heart',
                'detail' => 'donations-detail',
            ],

            [
                'id' => 'total-species',
                'label' => 'إجمالي الأنواع',
                'icon' => 'bug',
                'detail' => 'species-detail',
            ],

            [
                'id' => 'total-articles',
                'label' => 'مقالات الأنواع',
                'icon' => 'book-open',
                'detail' => 'articles-detail',
            ],

        ];

    @endphp

    <nav class="quick-links" aria-label="الوصول السريع">
        <a href="{{ url('admin/users') }}"><i data-lucide="users"></i>إدارة المستخدمين</a>
        <a href="{{ url('admin/creature-reports') }}"><i data-lucide="clipboard-list"></i>مراجعة البلاغات</a>
        <a href="{{ url('admin/orders') }}"><i data-lucide="shopping-cart"></i>إدارة الطلبات</a>
    </nav>
@foreach ([array_slice($statisticsCards, 0, 4, true), array_slice($statisticsCards, 4, null, true)] as $groupIndex => $metrics)
    @continue(empty($metrics))
    <section class="{{ $groupIndex === 0 ? 'metric-grid' : 'metric-summary' }}" aria-label="{{ $groupIndex === 0 ? 'الإحصاءات الرئيسية' : 'إحصاءات إضافية' }}">
    @foreach ($metrics as $card)
        <div @class([$groupIndex === 0 ? 'dashboard-card statistics-card' : 'metric-inline'])>

                <div class="statistics-icon">

                    <i data-lucide="{{ $card['icon'] }}"
                       class="h-6 w-6">
                    </i>

                </div>

                <p class="mt-4 text-sm text-muted">

                    {{ $card['label'] }}

                </p>

                <h2 id="{{ $card['id'] }}"
                    class="mt-2 text-3xl font-semibold
                           text-heading tabular-nums">

                    —

                </h2>

                <p id="{{ $card['detail'] }}"
                   class="mt-3 text-xs text-muted">

                    جارٍ تحميل الإحصاءات…

                </p>

            </div>

        @endforeach

    </section>
@endforeach


    {{-- =========================================
         Reports Analytics
    ========================================= --}}

    <section class="dashboard-card mb-6">

        <div class="mb-5 flex flex-wrap items-center
                    justify-between gap-3">

            <div>

                <h2 class="text-lg font-semibold text-heading">

                    تحليل البلاغات

                </h2>

                <p class="mt-1 text-sm text-muted">

                    بلاغات الكائنات واللدغات حسب الشهر

                </p>

            </div>

            <span class="dashboard-period">

                آخر ٦ أشهر

            </span>

        </div>

        <div id="reports-chart"
             class="dashboard-chart"
             aria-label="الرسم البياني للبلاغات الشهرية">
        </div>

    </section>


    {{-- =========================================
         Distribution Charts
    ========================================= --}}

    <section class="mb-6 grid grid-cols-1 gap-6
                    xl:grid-cols-3">

        {{-- Reports Distribution --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                توزيع البلاغات

            </h2>

            <p class="mt-1 text-sm text-muted">

                بلاغات الكائنات واللدغات

            </p>

            <div id="reports-distribution-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>


        {{-- Species Categories --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                تصنيفات الأنواع

            </h2>

            <p class="mt-1 text-sm text-muted">

                توزيع الأنواع حسب التصنيف

            </p>

            <div id="species-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>


        {{-- Donation Status --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                حالات التبرعات

            </h2>

            <p class="mt-1 text-sm text-muted">

                عمليات التبرع حسب حالة الدفع

            </p>

            <div id="donation-status-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>

    </section>


    {{-- =========================================
         User Growth & Monthly Donations
    ========================================= --}}

    <section class="mb-6 grid grid-cols-1 gap-6
                    xl:grid-cols-2">

        {{-- User Growth --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                نمو عدد المستخدمين

            </h2>

            <p class="mt-1 text-sm text-muted">

                التسجيلات الشهرية خلال آخر ٦ أشهر

            </p>

            <div id="users-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>


        {{-- Monthly Donations --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                التبرعات الشهرية

            </h2>

            <p class="mt-1 text-sm text-muted">

                عمليات التبرع بجميع الحالات

            </p>

            <div id="donations-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>

    </section>


    {{-- =========================================
         Successful Donations
    ========================================= --}}

    <section class="dashboard-card mb-6">

        <div class="flex items-center gap-4">

            <div class="statistics-icon">

                <i data-lucide="hand-heart"
                   class="h-6 w-6">
                </i>

            </div>

            <div>

                <h2 class="text-lg font-semibold text-heading">

                    التبرعات الناجحة

                </h2>

                <p class="mt-1 text-sm text-muted">

                    إجمالي المبالغ المدفوعة حسب العملة

                </p>

            </div>

        </div>

        <div id="donation-amounts"
             class="mt-5 grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-4">

            <p class="text-sm text-muted">

                جارٍ تحميل المبالغ…

            </p>

        </div>

    </section>


    {{-- =========================================
         Recent Activities
    ========================================= --}}

    <section class="dashboard-card">

        <div class="mb-5">

            <h2 class="text-lg font-semibold text-heading">

                آخر الأنشطة

            </h2>

            <p class="mt-1 text-sm text-muted">

                أحدث الأنشطة في WildGuard

            </p>

        </div>

        <div id="recent-activities"
             class="divide-y divide-border">

            <p class="py-8 text-center text-sm text-muted">

                جارٍ تحميل آخر الأنشطة…

            </p>

        </div>

    </section>

@endsection


@push('scripts')

    @vite('resources/js/admin/dashboard.js')

@endpush
