@extends('user.layouts.app')

@section('title', 'تبرعاتي')

@section('description', 'تابع سجل تبرعاتك ومساهماتك في مبادرة WildGuard.')

@section('content')

    <div id="donation-history-page"
         class="site-container py-8 md:py-12">

        {{-- Breadcrumb --}}
        <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-muted"
             aria-label="مسار الصفحة">

            <a href="{{ route('user.home') }}"
               class="hover:text-secondary">
                الرئيسية
            </a>

            <span>/</span>

            <a href="{{ route('user.donations.index') }}"
               class="hover:text-secondary">
                التبرعات
            </a>

            <span>/</span>

            <span class="font-semibold text-heading"
                  aria-current="page">
                تبرعاتي
            </span>

        </nav>


        {{-- Page Header --}}
        <section class="relative overflow-hidden rounded-section bg-[#063B30] p-6 md:p-10">

            <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">

                <div>

                    <div class="mb-4 flex items-center gap-2 text-sm font-semibold text-accent">

                        <i data-lucide="hand-heart"
                           class="size-5"></i>

                        مساهماتك تصنع فرقًا

                    </div>

                    <h1 class="text-3xl font-extrabold text-white md:text-4xl">
                        تبرعاتي ومساهماتي
                    </h1>

                    <p class="mt-3 max-w-xl text-sm leading-loose text-[#DFF9F0] md:text-base">

                        تابع سجل مساهماتك في دعم توفير الأمصال
                        المضادة للسموم ومساندة المصابين.

                    </p>

                </div>

                <a href="{{ route('user.donations.index') }}#donation-form"
                   class="btn-accent shrink-0">

                    <i data-lucide="hand-heart"
                       class="size-5"></i>

                    تبرع الآن

                </a>

            </div>

        </section>


        {{-- Statistics --}}
        @php

            $statistics = [
                [
                    'id' => 'donation-paid-total',
                    'label' => 'إجمالي المبالغ المدفوعة',
                    'icon' => 'wallet',
                ],
                [
                    'id' => 'donation-success-count',
                    'label' => 'التبرعات الناجحة',
                    'icon' => 'check-circle',
                ],
                [
                    'id' => 'donation-month-count',
                    'label' => 'تبرعات هذا الشهر الناجحة',
                    'icon' => 'calendar-days',
                ],
                [
                    'id' => 'donation-total-count',
                    'label' => 'إجمالي العمليات',
                    'icon' => 'receipt-text',
                ],
            ];

        @endphp

        <section class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
                 aria-label="إحصائيات التبرعات">

            @foreach ($statistics as $statistic)

                <article class="site-card min-w-0">

                    <div class="flex items-start justify-between gap-3">

                        <div class="min-w-0">

                            <p class="text-sm text-muted">

                                {{ $statistic['label'] }}

                            </p>

                            <p id="{{ $statistic['id'] }}"
                               class="mt-3 break-words text-xl font-extrabold text-heading md:text-2xl"
                               aria-live="polite">

                                —

                            </p>

                        </div>

                        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-secondary">

                            <i data-lucide="{{ $statistic['icon'] }}"
                               class="size-6"></i>

                        </div>

                    </div>

                </article>

            @endforeach

        </section>

        <p id="donation-statistics-error"
           class="mt-3 text-sm text-danger"
           role="alert"
           hidden>
        </p>


        {{-- Donation History --}}
        <section class="site-card mt-8">

            {{-- Section Header --}}
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

                <div>

                    <h2 class="text-xl font-bold md:text-2xl">
                        سجل التبرعات
                    </h2>

                    <p class="mt-1 text-sm text-muted">
                        جميع عمليات التبرع الخاصة بحسابك
                    </p>

                </div>

                <button id="donation-refresh"
                        type="button"
                        class="btn-secondary">

                    تحديث السجل

                </button>

            </div>


            {{-- Filters --}}
            <form id="donation-filters"
                  class="mb-6 grid grid-cols-1 gap-4 rounded-xl border border-border bg-background p-4 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Search --}}
                <div class="lg:col-span-2">

                    <label for="donation-search"
                           class="mb-2 block text-sm font-semibold">
                        البحث
                    </label>

                    <div class="flex items-center gap-2 rounded-xl border border-border bg-surface px-4">

                        <i data-lucide="search"
                           class="size-5 shrink-0 text-muted"></i>

                        <input
                            id="donation-search"
                            type="search"
                            maxlength="255"
                            placeholder="الرقم المرجعي للعملية"
                            class="min-h-12 w-full min-w-0 bg-transparent text-sm outline-none"
                        >

                    </div>

                </div>


                {{-- Status --}}
                <div>

                    <label for="donation-status-filter"
                           class="mb-2 block text-sm font-semibold">
                        حالة الدفع
                    </label>

                    <select id="donation-status-filter"
                            class="min-h-12 w-full rounded-xl border border-border bg-surface px-3 text-sm text-heading">

                        <option value="">جميع الحالات</option>

                        <!-- <option value="pending">بانتظار الدفع</option> -->

                        <option value="paid">مدفوع</option>

                        <option value="failed">فشل الدفع</option>

                        <option value="cancelled">ملغى</option>

                        <option value="refunded">مسترد</option>

                    </select>

                </div>


                <label class="block text-sm font-semibold">العملة
                    <select id="donation-currency-filter" class="mt-2 min-h-12 w-full rounded-xl border border-border bg-surface px-3">
                        <option value="">جميع العملات</option>
                        <option value="JOD">JOD — دينار أردني</option>
                        <option value="USD">USD — دولار أمريكي</option>
                    </select>
                </label>
                {{-- Sort --}}
                <div>

                    <label for="donation-sort"
                           class="mb-2 block text-sm font-semibold">
                        الترتيب
                    </label>

                    <select id="donation-sort"
                            class="min-h-12 w-full rounded-xl border border-border bg-surface px-3 text-sm text-heading">

                        <option value="latest">الأحدث أولًا</option>

                        <option value="oldest">الأقدم أولًا</option>

                        <option value="highest">المبلغ الأعلى</option>

                        <option value="lowest">المبلغ الأقل</option>

                    </select>

                </div>


                {{-- Date From --}}
                <div>

                    <label for="donation-date-from"
                           class="mb-2 block text-sm font-semibold">
                        من تاريخ
                    </label>

                    <input
                        id="donation-date-from"
                        type="date"
                        class="min-h-12 w-full rounded-xl border border-border bg-surface px-3 text-sm"
                    >

                </div>


                {{-- Date To --}}
                <div>

                    <label for="donation-date-to"
                           class="mb-2 block text-sm font-semibold">
                        إلى تاريخ
                    </label>

                    <input
                        id="donation-date-to"
                        type="date"
                        class="min-h-12 w-full rounded-xl border border-border bg-surface px-3 text-sm"
                    >

                </div>


                {{-- Filter Actions --}}
                <div class="flex flex-wrap items-end gap-2 lg:col-span-2">

                    <button type="submit"
                            class="btn-primary">

                        تطبيق الفلاتر

                    </button>

                    <button type="reset"
                            class="btn-secondary">

                        إعادة ضبط

                    </button>

                </div>

            </form>


            {{-- Loading State --}}
            <div id="donation-loading"
                 class="space-y-3"
                 role="status">

                <span class="sr-only">
                    جارٍ تحميل سجل التبرعات
                </span>

                @for ($i = 0; $i < 4; $i++)

                    <div class="h-20 animate-pulse rounded-xl bg-surface-hover motion-reduce:animate-none">
                    </div>

                @endfor

            </div>


            {{-- Error State --}}
            <div id="donation-error"
                 class="rounded-xl border border-danger/20 bg-danger/5 p-6 text-center"
                 hidden>

                <p id="donation-error-message"
                   class="text-sm text-danger"
                   role="alert">
                </p>

                <button id="donation-retry"
                        type="button"
                        class="btn-secondary mt-4">

                    إعادة المحاولة

                </button>

            </div>


            {{-- Empty State --}}
            <div id="donation-empty"
                 class="py-12 text-center"
                 hidden>

                <div class="mx-auto flex size-20 items-center justify-center rounded-2xl bg-accent-soft text-secondary">

                    <i data-lucide="hand-heart"
                       class="size-10"></i>

                </div>

                <h3 id="donation-empty-title"
                    class="mt-5 text-xl font-bold">

                    لا توجد تبرعات حتى الآن

                </h3>

                <p id="donation-empty-description"
                   class="mx-auto mt-2 max-w-md text-sm leading-loose text-muted">

                    يمكنك المشاركة في دعم توفير الأمصال
                    المضادة للسموم من خلال مبادرة WildGuard.

                </p>

                <a href="{{ route('user.donations.index') }}"
                   class="btn-primary mt-5">

                    صفحة التبرعات

                </a>

            </div>


            {{-- Donation Records --}}
            <div id="donation-list"
                 class="space-y-3"
                 aria-live="polite">
            </div>


            {{-- Pagination --}}
            <nav id="donation-pagination"
                 class="mt-6 flex flex-wrap items-center justify-center gap-2"
                 aria-label="صفحات سجل التبرعات">
            </nav>

            <p id="donation-pagination-info"
               class="mt-3 text-center text-sm text-muted">
            </p>

        </section>

    </div>


    {{-- Donation Details Modal --}}
    @include('user.donations.partials.details-modal')

@endsection

@push('scripts')

    @vite('resources/js/user/donations/history.js')

@endpush