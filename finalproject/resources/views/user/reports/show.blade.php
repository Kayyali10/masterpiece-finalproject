
@extends('user.layouts.app')

@section('title', 'تفاصيل البلاغ')

@section('description', 'استعرض تفاصيل بلاغك وتابع حالته في نظام البلاغات الخاص بمنصة WildGuard.')

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')

    {{-- Hero Section --}}

    <section class="report-form-hero">

        <div class="site-container">

            <a href="{{ route('user.reports.history') }}"
                class="report-back-link">

                <i data-lucide="arrow-right" class="size-4"></i>

                العودة إلى بلاغاتي

            </a>

            <div class="mt-8 text-center">

                <span class="reports-hero-icon">

                    <i
                        data-lucide="{{ $type === 'creature' ? 'binoculars' : 'heart-pulse' }}"
                        class="size-10"></i>

                </span>

                <p class="mt-5 font-english font-semibold text-[#19D39A]">

                    Report Details

                </p>

                <h1 class="mt-4 text-3xl font-extrabold text-white md:text-5xl">

                    تفاصيل بلاغ {{ $type === 'creature' ? 'المشاهدة' : 'اللدغ' }}

                </h1>

                <p class="mt-4 font-english text-lg text-[#DFF9F0]"
                    dir="ltr">

                    Report #{{ $id }}

                </p>

            </div>

        </div>

    </section>

    <section class="site-section">

        <div
            id="report-details"
            class="site-container"
            data-report-type="{{ $type }}"
            data-report-id="{{ $id }}"
            data-login-url="{{ route('user.login') }}"
            data-history-url="{{ route('user.reports.history') }}"
            data-storage-url="{{ asset('storage') }}">

            {{-- Guest State --}}

            <div id="details-guest"
                class="report-guest-notice"
                hidden>

                <span class="icon-box">

                    <i data-lucide="lock-keyhole"
                        class="size-6"></i>

                </span>

                <h2 class="mt-4 text-xl font-bold">

                    سجل دخولك لعرض تفاصيل البلاغ

                </h2>

                <p class="mt-3 text-sm leading-loose text-muted">

                    يمكنك استعراض تفاصيل البلاغات التي قدمتها
                    من خلال حسابك الشخصي.

                </p>

                <a href="{{ route('user.login') }}"
                    class="btn-primary mt-5">

                    تسجيل الدخول

                </a>

            </div>

            {{-- Loading State --}}

            <div id="details-loading"
                class="history-state"
                role="status"
                aria-live="polite"
                hidden>

                <span class="report-spinner"></span>

                <p class="mt-4 text-sm text-muted">

                    جاري تحميل تفاصيل البلاغ...

                </p>

            </div>

            {{-- Error State --}}

            <div id="details-error"
                class="history-state"
                role="alert"
                hidden>

                <span class="history-state-icon">

                    <i data-lucide="circle-alert"
                        class="size-10"></i>

                </span>

                <h2 id="details-error-title"
                    class="mt-5 text-2xl font-bold">

                    تعذر تحميل البلاغ

                </h2>

                <p id="details-error-message"
                    class="mt-3 text-sm leading-loose text-muted">

                    حدث خطأ أثناء استرجاع تفاصيل البلاغ.

                </p>

                <div class="mt-6 flex flex-wrap justify-center gap-3">

                    <button id="details-retry"
                        type="button"
                        class="btn-primary">

                        <i data-lucide="refresh-cw"
                            class="size-5"></i>

                        إعادة المحاولة

                    </button>

                    <a href="{{ route('user.reports.history') }}"
                        class="btn-secondary">

                        العودة إلى بلاغاتي

                    </a>

                </div>

            </div>

            {{-- Details Workspace --}}

            <div id="details-workspace" hidden>

                {{-- Report Overview --}}

                <article class="details-overview">

                    <div class="details-overview-heading">

                        <span class="details-overview-icon"
                            data-report-icon="{{ $type }}">

                            <i
                                data-lucide="{{ $type === 'creature' ? 'binoculars' : 'heart-pulse' }}"
                                class="size-9"></i>

                        </span>

                        <div class="min-w-0 flex-1">

                            <p class="text-sm text-muted">

                                {{ $type === 'creature' ? 'بلاغ مشاهدة كائن بري' : 'بلاغ حالة لدغ أو لسع' }}

                            </p>

                            <h2 id="details-creature-type"
                                class="details-report-title">

                                —

                            </h2>

                            <p id="details-reference"
                                class="mt-2 font-english text-xs text-muted">

                                Report #{{ $id }}

                            </p>

                        </div>

                        <span id="details-status"
                            class="history-status-badge">

                            —

                        </span>

                    </div>

                    <div class="details-overview-grid">

                        @foreach([
                            [
                                'created_at',
                                'calendar-plus',
                                'تاريخ تقديم البلاغ'
                            ],
                            [
                                'updated_at',
                                'refresh-cw',
                                'آخر تحديث'
                            ],
                            [
                                'governorate',
                                'map-pin',
                                'المحافظة'
                            ],
                            [
                                'area',
                                'map',
                                'المنطقة'
                            ]
                        ] as [$key, $icon, $label])

                            <div class="details-overview-item">

                                <i data-lucide="{{ $icon }}"
                                    class="size-5 text-secondary"></i>

                                <div class="min-w-0">

                                    <span class="text-xs text-muted">

                                        {{ $label }}

                                    </span>

                                    <strong data-detail="{{ $key }}"
                                        class="details-value">

                                        —

                                    </strong>

                                </div>

                            </div>

                        @endforeach

                    </div>

                </article>

                {{-- Refresh Error --}}

                <p id="details-refresh-error"
                    class="report-error"
                    role="alert"
                    hidden></p>

                <div class="details-layout">

                    {{-- Main Content --}}

                    <div class="details-main">

                        {{-- Report Information --}}

                        <article class="details-card">

                            <div class="details-card-heading">

                                <span class="icon-box">

                                    <i data-lucide="clipboard-list"
                                        class="size-6"></i>

                                </span>

                                <div>

                                    <h2 class="text-xl font-bold">

                                        معلومات البلاغ

                                    </h2>

                                    <p class="mt-1 text-xs text-muted">

                                        المعلومات التي تم تقديمها عند تسجيل البلاغ.

                                    </p>

                                </div>

                            </div>

                            <dl class="details-information-grid">

                                <div class="details-information-item">

                                    <dt>نوع الكائن</dt>

                                    <dd data-detail="creature_type">—</dd>

                                </div>

                                @if($type === 'creature')

                                    <div class="details-information-item">

                                        <dt>عدد الكائنات</dt>

                                        <dd data-detail="quantity">—</dd>

                                    </div>

                                    <div class="details-information-item">

                                        <dt>تاريخ ووقت المشاهدة</dt>

                                        <dd data-detail="observed_at">—</dd>

                                    </div>

                                @else

                                    <div class="details-information-item">

                                        <dt>تاريخ ووقت الحادثة</dt>

                                        <dd data-detail="incident_date">—</dd>

                                    </div>

                                @endif

                            </dl>

                            <div class="details-description">

                                <h3 class="font-bold">

                                    {{ $type === 'creature' ? 'وصف المشاهدة' : 'وصف الحادثة' }}

                                </h3>

                                <p data-detail="description"
                                    class="details-long-text">

                                    —

                                </p>

                            </div>

                        </article>

                        {{-- Medical Information - Bite Reports Only --}}

                        @if($type === 'bite')

                            <article class="details-card">

                                <div class="details-card-heading">

                                    <span class="icon-box">

                                        <i data-lucide="stethoscope"
                                            class="size-6"></i>

                                    </span>

                                    <div>

                                        <h2 class="text-xl font-bold">

                                            الأعراض والرعاية الطبية

                                        </h2>

                                        <p class="mt-1 text-xs text-muted">

                                            المعلومات الصحية المرفقة بالبلاغ.

                                        </p>

                                    </div>

                                </div>

                                <div id="details-medical-care"
                                    class="details-medical-care"
                                    data-care="unknown">

                                    <span class="details-medical-icon">

                                        <i
                                            id="details-medical-icon"
                                            data-lucide="circle-help"
                                            class="size-7"></i>

                                    </span>

                                    <div>

                                        <p class="text-xs text-muted">

                                            حالة الرعاية الطبية

                                        </p>

                                        <strong
                                            id="details-medical-label"
                                            class="mt-1 block font-bold">

                                            —

                                        </strong>

                                    </div>

                                </div>

                                <div class="details-description">

                                    <h3 class="font-bold">

                                        الأعراض التي ظهرت على المصاب

                                    </h3>

                                    <p data-detail="symptoms"
                                        class="details-long-text">

                                        —

                                    </p>

                                </div>

                                <p class="report-field-hint">

                                    هذه المعلومات مقدمة من صاحب البلاغ،
                                    ولا تمثل تشخيصًا طبيًا معتمدًا.

                                </p>

                            </article>

                        @endif

                        {{-- Geographic Information --}}

                        <article class="details-card">

                            <div class="details-card-heading">

                                <span class="icon-box">

                                    <i data-lucide="map-pin"
                                        class="size-6"></i>

                                </span>

                                <div>

                                    <h2 class="text-xl font-bold">

                                        الموقع الجغرافي

                                    </h2>

                                    <p class="mt-1 text-xs text-muted">

                                        {{ $type === 'creature' ? 'موقع مشاهدة الكائن.' : 'موقع حدوث اللدغ أو اللسع.' }}

                                    </p>

                                </div>

                            </div>

                            <dl class="details-information-grid">

                                <div class="details-information-item">

                                    <dt>المحافظة</dt>

                                    <dd data-detail="governorate">—</dd>

                                </div>

                                <div class="details-information-item">

                                    <dt>المنطقة</dt>

                                    <dd data-detail="area">—</dd>

                                </div>

                                <div class="details-information-item">

                                    <dt>أقرب معلم</dt>

                                    <dd data-detail="landmark">—</dd>

                                </div>

                            </dl>

                            {{-- Map Empty State --}}

                            <div id="details-map-empty"
                                class="details-empty-state"
                                hidden>

                                <i data-lucide="map-pin-off"
                                    class="size-8 text-muted"></i>

                                <p class="mt-3 text-sm text-muted">

                                    لم يتم تحديد إحداثيات جغرافية لهذا البلاغ.

                                </p>

                            </div>

                            {{-- Read-Only Map --}}

                            <div id="details-map-wrapper"
                                class="mt-6"
                                hidden>

                                <div id="report-details-map"
                                    class="report-map"></div>

                                <div class="report-coordinate-grid">

                                    <div class="report-coordinate">

                                        <span>Latitude</span>

                                        <strong
                                            data-detail="latitude"
                                            dir="ltr">

                                            —

                                        </strong>

                                    </div>

                                    <div class="report-coordinate">

                                        <span>Longitude</span>

                                        <strong
                                            data-detail="longitude"
                                            dir="ltr">

                                            —

                                        </strong>

                                    </div>

                                </div>

                                <p class="report-field-hint">

                                    الخريطة للعرض فقط، وتستخدم
                                    خدمة OpenStreetMap الخارجية.

                                </p>

                            </div>

                            <p id="details-map-error"
                                class="report-field-error"
                                role="alert"
                                hidden></p>

                        </article>

                        {{-- Report Image --}}

                        <article class="details-card">

                            <div class="details-card-heading">

                                <span class="icon-box">

                                    <i
                                        data-lucide="{{ $type === 'bite' ? 'lock-keyhole' : 'image' }}"
                                        class="size-6"></i>

                                </span>

                                <div>

                                    <h2 class="text-xl font-bold">

                                        {{ $type === 'creature' ? 'صورة المشاهدة' : 'صورة الإصابة' }}

                                    </h2>

                                    <p class="mt-1 text-xs text-muted">

                                        الصورة المرفقة عند تقديم البلاغ.

                                    </p>

                                </div>

                            </div>

                            {{-- No Image --}}

                            <div id="details-image-empty"
                                class="details-empty-state"
                                hidden>

                                <i data-lucide="image-off"
                                    class="size-8 text-muted"></i>

                                <p class="mt-3 text-sm text-muted">

                                    لا توجد صورة مرفقة بهذا البلاغ.

                                </p>

                            </div>

                            {{-- Private Image Notice --}}

                            @if($type === 'bite')

                                <div id="details-private-image"
                                    class="details-private-image"
                                    hidden>

                                    <span class="details-private-icon">

                                        <i data-lucide="lock-keyhole"
                                            class="size-9"></i>

                                    </span>

                                    <h3 class="mt-4 text-lg font-bold">

                                        صورة إصابة محمية

                                    </h3>

                                    <p class="mx-auto mt-3 max-w-md text-sm leading-loose text-muted">

                                        قد تحتوي الصورة على محتوى طبي حساس.
                                        يمكنك عرضها عند الحاجة باستخدام
                                        صلاحيات حسابك.

                                    </p>

                                    <button id="details-show-image"
                                        type="button"
                                        class="btn-primary mt-5">

                                        <i data-lucide="eye"
                                            class="size-5"></i>

                                        عرض الصورة المرفقة

                                    </button>

                                </div>

                            @endif

                            {{-- Image Loading --}}

                            <div id="details-image-loading"
                                class="details-empty-state"
                                role="status"
                                hidden>

                                <span class="report-spinner"></span>

                                <p class="mt-3 text-sm text-muted">

                                    جاري تحميل الصورة...

                                </p>

                            </div>

                            {{-- Image Preview --}}

                            <div id="details-image-wrapper"
                                class="details-image-wrapper"
                                hidden>

                                <img
                                    id="details-image"
                                    alt="{{ $type === 'creature' ? 'صورة الكائن المبلغ عنه' : 'صورة الإصابة المرفقة بالبلاغ' }}"
                                    decoding="async">

                                <div class="details-image-actions">

                                    @if($type === 'bite')

                                        <button id="details-hide-image"
                                            type="button"
                                            class="btn-secondary">

                                            <i data-lucide="eye-off"
                                                class="size-5"></i>

                                            إخفاء الصورة

                                        </button>

                                    @else

                                        <button id="details-expand-image"
                                            type="button"
                                            class="btn-secondary">

                                            <i data-lucide="maximize-2"
                                                class="size-5"></i>

                                            عرض الصورة بالحجم الكامل

                                        </button>

                                    @endif

                                </div>

                            </div>

                            <p id="details-image-error"
                                class="report-field-error"
                                role="alert"
                                hidden></p>

                        </article>

                    </div>

                    {{-- Sidebar --}}

                    <aside class="details-sidebar">

                        {{-- Current Report Status --}}

                        <article class="details-card">

                            <div class="details-card-heading">

                                <span class="icon-box">

                                    <i data-lucide="activity"
                                        class="size-6"></i>

                                </span>

                                <h2 class="text-lg font-bold">

                                    حالة البلاغ

                                </h2>

                            </div>

                            <div id="details-status-summary"
                                class="details-status-summary">

                                <span class="details-status-icon">

                                    <i
                                        id="details-status-icon"
                                        data-lucide="clock"
                                        class="size-8"></i>

                                </span>

                                <h3 id="details-status-label"
                                    class="mt-4 text-xl font-bold">

                                    —

                                </h3>

                                <p id="details-status-description"
                                    class="mt-3 text-sm leading-loose text-muted">

                                    —

                                </p>

                            </div>

                            <div class="details-last-update">

                                <span class="text-xs text-muted">

                                    آخر تحديث للبلاغ

                                </span>

                                <strong data-detail="updated_at"
                                    class="mt-2 block text-sm">

                                    —

                                </strong>

                            </div>

                            <button id="details-refresh"
                                type="button"
                                class="btn-secondary mt-5 w-full">

                                <i data-lucide="refresh-cw"
                                    class="size-5"></i>

                                تحديث حالة البلاغ

                            </button>

                        </article>

                        {{-- Submission Information --}}

                        <article class="details-card">

                            <div class="details-card-heading">

                                <span class="icon-box">

                                    <i data-lucide="info"
                                        class="size-6"></i>

                                </span>

                                <h2 class="text-lg font-bold">

                                    معلومات إضافية

                                </h2>

                            </div>

                            <dl class="details-sidebar-information">

                                <div>

                                    <dt>رقم البلاغ</dt>

                                    <dd class="font-english"
                                        dir="ltr">

                                        #{{ $id }}

                                    </dd>

                                </div>

                                <div>

                                    <dt>نوع البلاغ</dt>

                                    <dd>

                                        {{ $type === 'creature' ? 'مشاهدة كائن' : 'حالة لدغ' }}

                                    </dd>

                                </div>

                                <div>

                                    <dt>تاريخ التقديم</dt>

                                    <dd data-detail="created_at">

                                        —

                                    </dd>

                                </div>

                                <div>

                                    <dt>الصورة المرفقة</dt>

                                    <dd data-detail="image_status">

                                        —

                                    </dd>

                                </div>

                                <div>

                                    <dt>الإحداثيات</dt>

                                    <dd data-detail="location_status">

                                        —

                                    </dd>

                                </div>

                            </dl>

                        </article>

                        {{-- Privacy & Safety --}}

                        <div class="reports-safety-notice">

                            <i
                                data-lucide="{{ $type === 'bite' ? 'lock-keyhole' : 'shield-alert' }}"
                                class="size-6 shrink-0"></i>

                            <div>

                                <h3 class="font-bold text-inherit">

                                    {{ $type === 'bite' ? 'خصوصية معلوماتك' : 'تنبيه مهم' }}

                                </h3>

                                <p class="mt-2 text-xs leading-loose">

                                    @if($type === 'bite')

                                        تتضمن بلاغات اللدغ معلومات صحية
                                        خاصة. تجنب مشاركة محتوى البلاغ
                                        أو صورة الإصابة دون إذن.

                                    @else

                                        يساهم البلاغ في توثيق الحياة البرية،
                                        ولا يمثل تأكيدًا علميًا لهوية الكائن
                                        ما لم تتم مراجعته واعتماده.

                                    @endif

                                </p>

                            </div>

                        </div>

                        {{-- Navigation Actions --}}

                        <div class="details-sidebar-actions">

                            <a href="{{ route('user.reports.history') }}"
                                class="btn-secondary w-full">

                                <i data-lucide="history"
                                    class="size-5"></i>

                                بلاغاتي السابقة

                            </a>

                            <a href="{{ route('user.reports.index') }}"
                                class="btn-primary w-full">

                                <i data-lucide="plus"
                                    class="size-5"></i>

                                تقديم بلاغ جديد

                            </a>

                        </div>

                    </aside>

                </div>

            </div>

            {{-- Public Image Viewer --}}

            @if($type === 'creature')

                <dialog id="details-image-dialog"
                    class="details-image-dialog">

                    <div class="details-dialog-content">

                        <div class="details-dialog-header">

                            <h2 class="font-bold">

                                صورة المشاهدة

                            </h2>

                            <button id="details-close-dialog"
                                type="button"
                                class="details-dialog-close"
                                aria-label="إغلاق الصورة">

                                <i data-lucide="x"
                                    class="size-6"></i>

                            </button>

                        </div>

                        <img id="details-full-image"
                            alt="صورة المشاهدة بالحجم الكامل">

                    </div>

                </dialog>

            @endif

        </div>

    </section>

@endsection

@push('scripts')
    @vite('resources/js/user/reports/show.js')
@endpush
