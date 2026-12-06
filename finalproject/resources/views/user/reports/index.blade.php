
@extends('user.layouts.app')

@section('title', 'نظام البلاغات')

@section('description', 'ساهم في توثيق مشاهدات الكائنات البرية وحالات اللدغ واللسع في الأردن.')

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')

    <section class="reports-hero">
        <div class="site-container text-center">

            <span class="reports-hero-icon">
                <i data-lucide="clipboard-list" class="size-10"></i>
            </span>

            <p class="mt-5 font-english font-semibold text-[#19D39A]">
                WildGuard Reporting System
            </p>

            <h1 class="mt-4 text-4xl font-extrabold text-white md:text-6xl">
                بلاغك يصنع الفرق
            </h1>

            <p class="mx-auto mt-5 max-w-2xl leading-loose text-[#DFF9F0]">
                ساهم معنا في توثيق الحياة البرية وفهم انتشار الكائنات
                وتعزيز سلامة المجتمع في الأردن.
            </p>

        </div>
    </section>

    <section class="site-section">
        <div class="site-container">

            <div class="section-header">
                <span class="section-eyebrow">
                    شارك في حماية المجتمع
                </span>

                <h2 class="section-title">
                    اختر نوع البلاغ
                </h2>

                <p class="section-description">
                    اختر نوع البلاغ المناسب وشاركنا تفاصيل المشاهدة أو الحادثة.
                </p>
            </div>

            <div class="reports-types-grid">

                {{-- Creature Report --}}

                <article class="report-type-card">

                    <div class="report-type-image">

                        <img
                            src="{{ asset('assets/user/images/reports/creature-report.png') }}"
                            alt="كائن بري في بيئته الطبيعية"
                            width="800"
                            height="450"
                            loading="lazy">

                        <span class="report-type-tag">
                            <i data-lucide="binoculars" class="size-4"></i>
                            Wildlife Observation
                        </span>

                    </div>

                    <div class="report-type-content">

                        <span class="report-type-icon">
                            <i data-lucide="map-pin" class="size-7"></i>
                        </span>

                        <h3 class="mt-5 text-2xl font-bold">
                            الإبلاغ عن مشاهدة كائن
                        </h3>

                        <p class="mt-3 leading-loose text-muted">
                            شاهدت أفعى أو عقربًا أو عنكبوتًا أو كائنًا بريًا؟
                            ساعدنا في توثيق المشاهدة وموقعها.
                        </p>

                        <ul class="report-type-features">

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                تحديد نوع الكائن وعدده
                            </li>

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                إضافة صورة للمشاهدة
                            </li>

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                تحديد الموقع الجغرافي
                            </li>

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                إمكانية الاستعانة بالتعرف الذكي
                            </li>

                        </ul>

                        <a href="{{ route('user.reports.creature') }}"
                            class="btn-primary mt-auto w-full">

                            تقديم بلاغ مشاهدة

                            <i data-lucide="arrow-left" class="size-5"></i>

                        </a>

                    </div>

                </article>

                {{-- Bite Report --}}

                <article class="report-type-card">

                    <div class="report-type-image">

                        <img
                            src="{{ asset('assets/user/images/reports/bite-report.png') }}"
                            alt="معدات الإسعافات الأولية"
                            width="800"
                            height="450"
                            loading="lazy">

                        <span class="report-type-tag">
                            <i data-lucide="heart-pulse" class="size-4"></i>
                            Bite & Sting Report
                        </span>

                    </div>

                    <div class="report-type-content">

                        <span class="report-type-icon report-type-icon-bite">
                            <i data-lucide="heart-pulse" class="size-7"></i>
                        </span>

                        <h3 class="mt-5 text-2xl font-bold">
                            الإبلاغ عن حالة لدغ
                        </h3>

                        <p class="mt-3 leading-loose text-muted">
                            ساهم في توثيق حالات اللدغ واللسع والمعلومات
                            المتعلقة بها لتعزيز التوعية والسلامة المجتمعية.
                        </p>

                        <ul class="report-type-features">

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                تسجيل معلومات الحادثة
                            </li>

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                توثيق الأعراض والرعاية الطبية
                            </li>

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                تحديد مكان وتاريخ الحادثة
                            </li>

                            <li>
                                <i data-lucide="check-circle" class="size-4"></i>
                                حماية خصوصية صور الإصابة
                            </li>

                        </ul>

                        <a href="{{ route('user.reports.bite') }}"
                            class="btn-primary mt-auto w-full">

                            تقديم بلاغ لدغ

                            <i data-lucide="arrow-left" class="size-5"></i>

                        </a>

                    </div>

                </article>

            </div>

            {{-- My Reports --}}

            <a href="{{ route('user.reports.history') }}"
                class="reports-history-card">

                <span class="reports-history-icon">
                    <i data-lucide="history" class="size-8"></i>
                </span>

                <div class="min-w-0 flex-1">

                    <h3 class="text-xl font-bold">
                        بلاغاتي السابقة
                    </h3>

                    <p class="mt-2 text-sm leading-loose text-muted">
                        استعرض البلاغات التي قدمتها وتابع حالتها
                        واطلع على تفاصيلها وإحصائياتها.
                    </p>

                </div>

                <span class="reports-history-arrow">
                    <i data-lucide="arrow-left" class="size-6"></i>
                </span>

            </a>

            {{-- Safety Notice --}}

            <div class="reports-safety-notice">

                <i data-lucide="shield-alert" class="size-8 shrink-0"></i>

                <div>
                    <h3 class="font-bold text-inherit">
                        سلامتك أولًا
                    </h3>

                    <p class="mt-2 text-sm leading-loose">
                        لا تقترب من الكائن أو تحاول الإمساك به لتقديم البلاغ.
                        نظام البلاغات ليس خدمة طوارئ.
                        عند الاشتباه بلدغة أفعى أو ظهور أعراض خطيرة،
                        اطلب الرعاية الطبية الطارئة فورًا.
                    </p>
                </div>

            </div>

        </div>
    </section>

    {{-- Reporting Process --}}

    <section class="site-section bg-surface">
        <div class="site-container">

            <div class="section-header">

                <span class="section-eyebrow">
                    Reporting Process
                </span>

                <h2 class="section-title">
                    كيف يعمل نظام البلاغات؟
                </h2>

            </div>

            <div class="reports-process-grid">

                @foreach([
                    [
                        'clipboard-list',
                        '01',
                        'تقديم البلاغ',
                        'اختر نوع البلاغ وأدخل المعلومات المطلوبة.'
                    ],
                    [
                        'search',
                        '02',
                        'مراجعة المعلومات',
                        'تراجع الإدارة تفاصيل البلاغ والمعلومات المرفقة.'
                    ],
                    [
                        'bell',
                        '03',
                        'متابعة الحالة',
                        'تابع حالة البلاغ من خلال صفحة بلاغاتي.'
                    ]
                ] as [$icon, $number, $title, $description])

                    <article class="reports-process-card">

                        <div class="flex items-center justify-between">

                            <span class="icon-box">
                                <i data-lucide="{{ $icon }}" class="size-6"></i>
                            </span>

                            <span class="reports-process-number">
                                {{ $number }}
                            </span>

                        </div>

                        <h3 class="mt-5 text-xl font-bold">
                            {{ $title }}
                        </h3>

                        <p class="mt-3 text-sm leading-loose text-muted">
                            {{ $description }}
                        </p>

                    </article>

                @endforeach

            </div>

        </div>
    </section>

@endsection
