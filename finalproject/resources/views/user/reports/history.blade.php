
@extends('user.layouts.app')

@section('title', 'بلاغاتي وإحصائياتي')

@section('description', 'تابع بلاغاتك السابقة واطلع على حالتها وإحصائيات مساهماتك في WildGuard.')

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')

    {{-- Hero Section --}}

    <section class="report-form-hero">

        <div class="site-container">

            <a href="{{ route('user.reports.index') }}"
                class="report-back-link">

                <i data-lucide="arrow-right" class="size-4"></i>

                العودة إلى البلاغات

            </a>

            <div class="mt-8 text-center">

                <span class="reports-hero-icon">

                    <i data-lucide="history" class="size-10"></i>

                </span>

                <p class="mt-5 font-english font-semibold text-[#19D39A]">

                    My Reports & Statistics

                </p>

                <h1 class="mt-4 text-3xl font-extrabold text-white md:text-5xl">

                    بلاغاتي وإحصائياتي

                </h1>

                <p class="mx-auto mt-4 max-w-2xl leading-loose text-[#DFF9F0]">

                    تابع حالة بلاغاتك واطلع على مساهماتك
                    في حماية المجتمع والحياة البرية.

                </p>

            </div>

        </div>

    </section>

    <section class="site-section">

        <div id="reports-history"
            class="site-container"
            data-login-url="{{ route('user.login') }}"
            data-creature-url="{{ route('user.reports.creature') }}"
            data-bite-url="{{ route('user.reports.bite') }}"
            data-creature-details-url="{{ route('user.reports.show', ['type' => 'creature', 'id' => 0]) }}"
            data-bite-details-url="{{ route('user.reports.show', ['type' => 'bite', 'id' => 0]) }}">

            {{-- Guest State --}}

            <div id="history-guest"
                class="report-guest-notice" hidden>

                <span class="icon-box">

                    <i data-lucide="lock-keyhole"
                        class="size-6"></i>

                </span>

                <h2 class="mt-4 text-xl font-bold">

                    سجل دخولك لعرض بلاغاتك

                </h2>

                <p class="mt-3 text-sm leading-loose text-muted">

                    يمكنك استعراض بلاغاتك السابقة ومتابعة حالتها
                    من خلال تسجيل الدخول إلى حسابك.

                </p>

                <a href="{{ route('user.login') }}"
                    class="btn-primary mt-5">

                    تسجيل الدخول

                </a>

            </div>

            {{-- Reports Workspace --}}

            <div id="history-workspace" hidden>

                {{-- Statistics Section --}}

                <div class="history-section-heading">

                    <div>

                        <span class="section-eyebrow">

                            Your Contributions

                        </span>

                        <h2 class="mt-2 text-2xl font-bold md:text-3xl">

                            نظرة عامة

                        </h2>

                        <p class="mt-2 text-sm leading-loose text-muted">

                            إحصائيات جميع البلاغات التي قدمتها عبر WildGuard.

                        </p>

                    </div>

                    <button id="history-refresh"
                        type="button"
                        class="btn-secondary">

                        <i data-lucide="refresh-cw" class="size-5"></i>

                        تحديث البيانات

                    </button>

                </div>

                <p id="statistics-error"
                    class="report-error"
                    role="alert"
                    hidden></p>

                <div id="history-statistics"
                    class="history-statistics-grid"
                    aria-busy="true">

                    @foreach([
                        [
                            'total',
                            'clipboard-list',
                            'إجمالي البلاغات',
                            'جميع البلاغات المقدمة'
                        ],
                        [
                            'creature',
                            'binoculars',
                            'بلاغات المشاهدة',
                            'مشاهدات الكائنات البرية'
                        ],
                        [
                            'bite',
                            'heart-pulse',
                            'بلاغات اللدغ',
                            'حالات اللدغ واللسع'
                        ],
                        [
                            'pending',
                            'clock',
                            'قيد الانتظار',
                            'بانتظار مراجعة الإدارة'
                        ],
                        [
                            'under_review',
                            'search',
                            'قيد المراجعة',
                            'بلاغات يتم مراجعتها'
                        ],
                        [
                            'this_month',
                            'calendar-days',
                            'بلاغات هذا الشهر',
                            'مساهماتك خلال الشهر الحالي'
                        ]
                    ] as [$key, $icon, $title, $description])

                        <article class="history-stat-card">

                            <div class="flex items-center justify-between">

                                <span class="history-stat-icon"
                                    data-stat-icon="{{ $key }}">

                                    <i data-lucide="{{ $icon }}"
                                        class="size-6"></i>

                                </span>

                                <strong
                                    class="history-stat-number"
                                    data-stat="{{ $key }}">

                                    —

                                </strong>

                            </div>

                            <h3 class="mt-5 font-bold">

                                {{ $title }}

                            </h3>

                            <p class="mt-2 text-xs leading-loose text-muted">

                                {{ $description }}

                            </p>

                        </article>

                    @endforeach

                </div>

                {{-- Statistics Breakdown --}}

                <div class="history-insights-grid">

                    {{-- Status Distribution --}}

                    <article class="history-insight-card">

                        <div class="flex items-center gap-3">

                            <span class="icon-box">

                                <i data-lucide="chart-pie"
                                    class="size-6"></i>

                            </span>

                            <div>

                                <h3 class="text-lg font-bold">

                                    توزيع حالات البلاغات

                                </h3>

                                <p class="mt-1 text-xs text-muted">

                                    إحصائيات حسب نوع البلاغ المحدد

                                </p>

                            </div>

                        </div>

                        <div id="history-status-breakdown"
                            class="history-breakdown">

                            <p class="text-sm text-muted">

                                جاري تحميل الإحصائيات...

                            </p>

                        </div>

                    </article>

                    {{-- Creature Distribution --}}

                    <article class="history-insight-card">

                        <div class="flex items-center gap-3">

                            <span class="icon-box">

                                <i data-lucide="chart-bar"
                                    class="size-6"></i>

                            </span>

                            <div>

                                <h3 class="text-lg font-bold">

                                    أكثر الكائنات المبلغ عنها

                                </h3>

                                <p class="mt-1 text-xs text-muted">

                                    توزيع البلاغات حسب نوع الكائن

                                </p>

                            </div>

                        </div>

                        <div id="history-creature-breakdown"
                            class="history-breakdown">

                            <p class="text-sm text-muted">

                                جاري تحميل الإحصائيات...

                            </p>

                        </div>

                    </article>

                </div>

                {{-- Medical Statistics --}}

                <article id="history-medical-statistics"
                    class="history-insight-card mt-6"
                    hidden>

                    <div class="flex items-center gap-3">

                        <span class="icon-box">

                            <i data-lucide="heart-pulse"
                                class="size-6"></i>

                        </span>

                        <div>

                            <h3 class="text-lg font-bold">

                                إحصائيات الرعاية الطبية

                            </h3>

                            <p class="mt-1 text-xs text-muted">

                                معلومات الرعاية الطبية في بلاغات اللدغ التي قدمتها

                            </p>

                        </div>

                    </div>

                    <div class="history-medical-grid">

                        @foreach([
                            ['received', 'check-circle', 'تلقى الرعاية الطبية'],
                            ['not_received', 'circle-x', 'لم يتلق الرعاية الطبية'],
                            ['unknown', 'circle-help', 'غير معروف']
                        ] as [$key, $icon, $label])

                            <div class="history-medical-stat">

                                <i data-lucide="{{ $icon }}"
                                    class="size-6 text-secondary"></i>

                                <strong
                                    data-medical-stat="{{ $key }}"
                                    class="font-english text-2xl font-bold">

                                    —

                                </strong>

                                <span class="text-xs text-muted">

                                    {{ $label }}

                                </span>

                            </div>

                        @endforeach

                    </div>

                </article>

                {{-- Reports Listing --}}

                <div class="history-section-heading mt-12">

                    <div>

                        <span class="section-eyebrow">

                            Reports History

                        </span>

                        <h2 class="mt-2 text-2xl font-bold md:text-3xl">

                            البلاغات السابقة

                        </h2>

                        <p class="mt-2 text-sm leading-loose text-muted">

                            استعرض بلاغاتك وابحث فيها وتابع حالتها.

                        </p>

                    </div>

                    <a href="{{ route('user.reports.index') }}"
                        class="btn-primary">

                        <i data-lucide="plus" class="size-5"></i>

                        تقديم بلاغ جديد

                    </a>

                </div>

                <div class="history-list-card">

                    {{-- Report Type Tabs --}}

                    <div class="history-tabs"
                        role="tablist"
                        aria-label="نوع البلاغات">

                        <button
                            id="history-creature-tab"
                            type="button"
                            role="tab"
                            data-history-tab="creature"
                            aria-selected="true"
                            aria-controls="history-results-panel"
                            class="history-tab is-active">

                            <i data-lucide="binoculars"
                                class="size-5"></i>

                            <span>بلاغات المشاهدة</span>

                            <span class="history-tab-count"
                                data-tab-count="creature">

                                —

                            </span>

                        </button>

                        <button
                            id="history-bite-tab"
                            type="button"
                            role="tab"
                            data-history-tab="bite"
                            aria-selected="false"
                            aria-controls="history-results-panel"
                            tabindex="-1"
                            class="history-tab">

                            <i data-lucide="heart-pulse"
                                class="size-5"></i>

                            <span>بلاغات اللدغ</span>

                            <span class="history-tab-count"
                                data-tab-count="bite">

                                —

                            </span>

                        </button>

                    </div>

                    {{-- Filters --}}

                    <form id="history-filters"
                        class="history-filters">

                        <div class="history-search">

                            <label for="history-search"
                                class="form-label">

                                البحث

                            </label>

                            <div class="history-search-input">

                                <i data-lucide="search"
                                    class="size-5"></i>

                                <input
                                    id="history-search"
                                    name="search"
                                    type="search"
                                    maxlength="255"
                                    class="form-input"
                                    placeholder="ابحث عن كائن أو منطقة أو وصف...">

                            </div>

                        </div>

                        <div>

                            <label for="history-status"
                                class="form-label">

                                حالة البلاغ

                            </label>

                            <select id="history-status"
                                name="status"
                                class="form-input">

                                <option value="">

                                    جميع الحالات

                                </option>

                            </select>

                        </div>

                        <div>

                            <label for="history-governorate"
                                class="form-label">

                                المحافظة

                            </label>

                            <select id="history-governorate"
                                name="governorate"
                                class="form-input">

                                <option value="">

                                    جميع المحافظات

                                </option>

                                @foreach([
                                    'عمان',
                                    'إربد',
                                    'الزرقاء',
                                    'البلقاء',
                                    'المفرق',
                                    'جرش',
                                    'عجلون',
                                    'مادبا',
                                    'الكرك',
                                    'الطفيلة',
                                    'معان',
                                    'العقبة'
                                ] as $governorate)

                                    <option value="{{ $governorate }}">

                                        {{ $governorate }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div>

                            <label for="history-creature-type"
                                class="form-label">

                                نوع الكائن

                            </label>

                            <input
                                id="history-creature-type"
                                name="creature_type"
                                type="text"
                                maxlength="150"
                                class="form-input"
                                placeholder="جميع الكائنات">

                        </div>

                        {{-- Advanced Filters --}}

                        <div class="history-filter-actions">

                            <button
                                id="history-advanced-toggle"
                                type="button"
                                class="btn-secondary"
                                aria-expanded="false"
                                aria-controls="history-advanced-filters">

                                <i data-lucide="sliders-horizontal"
                                    class="size-5"></i>

                                خيارات متقدمة

                                <i data-lucide="chevron-down"
                                    class="size-4"></i>

                            </button>

                            <button
                                id="history-reset"
                                type="button"
                                class="btn-secondary">

                                <i data-lucide="rotate-ccw"
                                    class="size-4"></i>

                                إعادة ضبط

                            </button>

                            <button type="submit"
                                class="btn-primary">

                                <i data-lucide="search"
                                    class="size-5"></i>

                                بحث

                            </button>

                        </div>

                        <div id="history-advanced-filters"
                            class="history-advanced-filters"
                            hidden>

                            <div>

                                <label for="history-from-date"
                                    class="form-label">

                                    من تاريخ

                                </label>

                                <input
                                    id="history-from-date"
                                    name="from_date"
                                    type="date"
                                    class="form-input">

                            </div>

                            <div>

                                <label for="history-to-date"
                                    class="form-label">

                                    إلى تاريخ

                                </label>

                                <input
                                    id="history-to-date"
                                    name="to_date"
                                    type="date"
                                    class="form-input">

                            </div>

                            <div>

                                <label for="history-sort"
                                    class="form-label">

                                    ترتيب البلاغات

                                </label>

                                <select id="history-sort"
                                    class="form-input">

                                    <option value="newest">

                                        الأحدث أولًا

                                    </option>

                                    <option value="oldest">

                                        الأقدم أولًا

                                    </option>

                                    <option value="updated">

                                        آخر تحديث

                                    </option>

                                </select>

                            </div>

                            <div>

                                <label for="history-per-page"
                                    class="form-label">

                                    عدد النتائج

                                </label>

                                <select
                                    id="history-per-page"
                                    name="per_page"
                                    class="form-input">

                                    <option value="10">10</option>

                                    <option value="20">20</option>

                                    <option value="50">50</option>

                                </select>

                            </div>

                            <div id="history-medical-filter"
                                hidden>

                                <label for="history-medical-care"
                                    class="form-label">

                                    الرعاية الطبية

                                </label>

                                <select
                                    id="history-medical-care"
                                    name="received_medical_care"
                                    class="form-input">

                                    <option value="">

                                        جميع الحالات

                                    </option>

                                    <option value="1">

                                        تلقى الرعاية الطبية

                                    </option>

                                    <option value="0">

                                        لم يتلق الرعاية الطبية

                                    </option>

                                </select>

                            </div>

                            <p id="history-date-hint"
                                class="report-field-hint">

                                الفلترة حسب تاريخ تقديم بلاغ المشاهدة.

                            </p>

                        </div>

                    </form>

                    {{-- Filter Errors --}}

                    <p id="history-filter-error"
                        class="report-error"
                        role="alert"
                        hidden></p>

                    {{-- Reports Results --}}

                    <div id="history-results-panel"
                        role="tabpanel"
                        aria-labelledby="history-creature-tab">

                        <div class="history-results-heading">

                            <p id="history-result-count"
                                class="text-sm text-muted"
                                aria-live="polite">

                                جاري تحميل البلاغات...

                            </p>

                        </div>

                        {{-- Loading State --}}

                        <div id="history-loading"
                            class="history-state"
                            role="status"
                            hidden>

                            <span class="report-spinner"></span>

                            <p class="mt-4 text-sm text-muted">

                                جاري تحميل البلاغات...

                            </p>

                        </div>

                        {{-- Error State --}}

                        <div id="history-error"
                            class="history-state"
                            role="alert"
                            hidden>

                            <span class="history-state-icon">

                                <i data-lucide="circle-alert"
                                    class="size-10"></i>

                            </span>

                            <h3 class="mt-5 text-xl font-bold">

                                تعذر تحميل البلاغات

                            </h3>

                            <p id="history-error-message"
                                class="mt-3 text-sm text-muted">

                                حدث خطأ أثناء استرجاع البيانات.

                            </p>

                            <button id="history-retry"
                                type="button"
                                class="btn-primary mt-6">

                                <i data-lucide="refresh-cw"
                                    class="size-5"></i>

                                إعادة المحاولة

                            </button>

                        </div>

                        {{-- Empty State --}}

                        <div id="history-empty"
                            class="history-state"
                            hidden>

                            <span class="history-state-icon">

                                <i data-lucide="clipboard-list"
                                    class="size-10"></i>

                            </span>

                            <h3 id="history-empty-title"
                                class="mt-5 text-xl font-bold">

                                لا توجد بلاغات حتى الآن

                            </h3>

                            <p id="history-empty-description"
                                class="mt-3 text-sm leading-loose text-muted">

                                يمكنك تقديم بلاغك الأول والمساهمة
                                في حماية المجتمع والحياة البرية.

                            </p>

                            <a id="history-empty-create"
                                href="{{ route('user.reports.creature') }}"
                                class="btn-primary mt-6">

                                <i data-lucide="plus"
                                    class="size-5"></i>

                                تقديم بلاغ

                            </a>

                            <button id="history-empty-reset"
                                type="button"
                                class="btn-secondary mt-6"
                                hidden>

                                مسح عوامل التصفية

                            </button>

                        </div>

                        {{-- Dynamic Reports Cards --}}

                        <div id="history-results"
                            class="history-results-grid"
                            aria-busy="false">

                        </div>

                        {{-- Pagination --}}

                        <nav id="history-pagination"
                            class="history-pagination"
                            aria-label="صفحات البلاغات"
                            hidden>

                            <button
                                id="history-prev-page"
                                type="button"
                                class="btn-secondary">

                                <i data-lucide="chevron-right"
                                    class="size-5"></i>

                                السابق

                            </button>

                            <div id="history-page-numbers"
                                class="history-page-numbers">

                            </div>

                            <button
                                id="history-next-page"
                                type="button"
                                class="btn-secondary">

                                التالي

                                <i data-lucide="chevron-left"
                                    class="size-5"></i>

                            </button>

                        </nav>

                    </div>

                </div>

            </div>

            {{-- Report Card Template --}}

            <template id="history-report-template">

                <article class="history-report-card">

                    <div class="history-report-top">

                        <span class="history-report-reference"
                            data-card-reference>

                            —

                        </span>

                        <span class="history-status-badge"
                            data-card-status>

                            —

                        </span>

                    </div>

                    <div class="history-report-body">

                        <span class="history-report-icon">

                            <i data-card-icon
                                data-lucide="binoculars"
                                class="size-7"></i>

                        </span>

                        <div class="min-w-0 flex-1">

                            <p class="text-xs text-muted"
                                data-card-type></p>

                            <h3 class="history-report-title"
                                data-card-title></h3>

                        </div>

                    </div>

                    <p class="history-report-description"
                        data-card-description></p>

                    <div class="history-report-meta">

                        <div>

                            <i data-lucide="map-pin"
                                class="size-4"></i>

                            <span data-card-location></span>

                        </div>

                        <div>

                            <i data-lucide="calendar"
                                class="size-4"></i>

                            <span data-card-date></span>

                        </div>

                        <div data-card-image-row hidden>

                            <i data-lucide="image"
                                class="size-4"></i>

                            <span>يحتوي على صورة مرفقة</span>

                        </div>

                    </div>

                    <div class="history-report-footer">

                        <span class="text-xs text-muted"
                            data-card-updated></span>

                        <a class="btn-secondary"
                            data-card-link>

                            عرض التفاصيل

                            <i data-lucide="arrow-left"
                                class="size-4"></i>

                        </a>

                    </div>

                </article>

            </template>

        </div>

    </section>

@endsection

@push('scripts')
    @vite('resources/js/user/reports/history.js')
@endpush
