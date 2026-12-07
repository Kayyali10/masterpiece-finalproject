
@extends('admin.layouts.app')

@section('title', 'بلاغات اللدغات')

@section('content')

{{-- Page Heading --}}
<div class="mb-6">

    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
        بلاغات اللدغات
    </h1>

    <p class="mt-2 text-sm text-muted">
        متابعة حوادث اللدغات المبلّغ عنها وإدارتها.
    </p>

</div>


{{-- =========================================
     Statistics Cards
========================================= --}}

@php

    $cards = [
        'total_reports' => ['إجمالي البلاغات', 'heart-pulse'],
        'pending' => ['قيد الانتظار', 'clock'],
        'under_review' => ['قيد المراجعة', 'search'],
        'reviewed' => ['تمت المراجعة', 'check-circle'],
        'closed' => ['مغلق', 'check-check'],
        'medical_received' => ['تلقّوا رعاية طبية', 'heart-pulse'],
        'medical_not_received' => ['لم يتلقوا رعاية طبية', 'alert-circle'],
        'medical_unknown' => ['الرعاية الطبية غير معروفة', 'help-circle'],
    ];

@endphp

@foreach ([array_slice($cards, 0, 4, true), array_slice($cards, 4, null, true)] as $groupIndex => $metrics)
    @continue(empty($metrics))
    <section class="{{ $groupIndex === 0 ? 'metric-grid' : 'metric-summary' }}" aria-label="{{ $groupIndex === 0 ? 'الإحصاءات الرئيسية' : 'إحصاءات إضافية' }}">
    @foreach ($metrics as $key => $card)
        <div @class([$groupIndex === 0 ? 'dashboard-card statistics-card' : 'metric-inline'])>

            <div class="statistics-icon">

                <i data-lucide="{{ $card[1] }}"
                   class="h-6 w-6"></i>

            </div>

            <p class="mt-4 text-sm text-muted">
                {{ $card[0] }}
            </p>

            <h2 data-report-stat="{{ $key }}"
                class="mt-2 text-3xl font-semibold text-heading">
                —
            </h2>

        </div>

    @endforeach

</section>
@endforeach


{{-- =========================================
     Charts
========================================= --}}

<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            البلاغات حسب نوع الكائن
        </h2>

        <div id="report-types-chart"
             class="dashboard-chart mt-4"></div>

    </div>

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            البلاغات حسب المحافظة
        </h2>

        <div id="report-governorates-chart"
             class="dashboard-chart mt-4"></div>

    </div>

</section>


{{-- =========================================
     Filters and Table
========================================= --}}

<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        جميع بلاغات اللدغات
    </h2>


    {{-- Filters --}}

    <form id="reports-filters" class="management-filters">
        <div>

            <label for="report-search" class="filter-label">
                بحث
            </label>

            <input id="report-search"
                   name="search"
                   type="search"
                   maxlength="255"
                   class="form-input"
                   placeholder="ابحث في البلاغات…">

        </div>
        <div>

            <label for="report-status" class="filter-label">
                الحالة
            </label>

            <select id="report-status"
                    name="status"
                    class="form-input">

                <option value="">جميع الحالات</option>
                <option value="pending">قيد الانتظار</option>
                <option value="under_review">قيد المراجعة</option>
                <option value="reviewed">تمت المراجعة</option>
                <option value="closed">مغلق</option>

            </select>

        </div>
        @component('admin.partials.advanced-filters')
<div>

            <label for="report-creature" class="filter-label">
                نوع الكائن
            </label>

            <select id="report-creature"
                    name="creature_type"
                    class="form-input">

                <option value="">جميع الأنواع</option>

            </select>

        </div>
<div>

            <label for="report-governorate" class="filter-label">
                المحافظة
            </label>

            <select id="report-governorate"
                    name="governorate"
                    class="form-input">

                <option value="">جميع المحافظات</option>

            </select>

        </div>
<div>

            <label for="medical-care" class="filter-label">
                الرعاية الطبية
            </label>

            <select id="medical-care"
                    name="received_medical_care"
                    class="form-input">

                <option value="">الكل</option>
                <option value="1">تلقّى الرعاية</option>
                <option value="0">لم تُتلقَّ الرعاية</option>

            </select>

        </div>
<div>

            <label for="report-from" class="filter-label">
                الحادثة من تاريخ
            </label>

            <input id="report-from"
                   name="from_date"
                   type="date"
                   class="form-input">

        </div>
<div>

            <label for="report-to" class="filter-label">
                الحادثة إلى تاريخ
            </label>

            <input id="report-to"
                   name="to_date"
                   type="date"
                   class="form-input">

        </div>

        @endcomponent
        <div class="flex items-end gap-2">

            <button type="submit" class="btn-primary">
                تطبيق
            </button>

            <button type="reset" class="btn-secondary">
                إعادة ضبط
            </button>

        </div>
        <div class="applied-filters" aria-label="الفلاتر المطبقة"></div>
    </form>


    {{-- Reports Table --}}

    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>

                <tr>
                    <th scope="col">المعرّف</th>
                    <th scope="col">مقدّم البلاغ</th>
                    <th scope="col">نوع الكائن</th>
                    <th scope="col">الموقع</th>
                    <th scope="col">تاريخ الحادثة</th>
                    <th scope="col">الرعاية الطبية</th>
                    <th scope="col">الحالة</th>
                    <th scope="col">تاريخ التقديم</th>
                    <th scope="col">الإجراءات</th>
                </tr>

            </thead>

            <tbody id="reports-table-body">

                <tr>

                    <td colspan="9" class="table-state">
                        جارٍ تحميل البلاغات…
                    </td>

                </tr>

            </tbody>

        </table>

    </div>


    {{-- Pagination --}}

    <div class="management-pagination">
        <div class="page-size">

            <label for="reports-per-page" class="filter-label">
                عدد النتائج في الصفحة
            </label>

            <select form="reports-filters" id="reports-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>

        </div>

        <p id="reports-pagination-info"
           class="text-sm text-muted">
            جارٍ التحميل…
        </p>

        <nav id="reports-pagination"
             class="pagination-buttons"
             aria-label="التنقل بين صفحات البلاغات"></nav>

    </div>

</section>


{{-- =========================================
     Details Modal
========================================= --}}

<dialog id="report-details-modal"
        class="management-modal management-modal-lg"
        aria-labelledby="report-details-title">

    <div class="modal-header">

        <h2 id="report-details-title"
            class="text-xl font-semibold text-heading">
            تفاصيل بلاغ اللدغة
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="report-details-modal"
                aria-label="إغلاق">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="report-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                class="btn-secondary"
                data-close-dialog="report-details-modal">

            إغلاق

        </button>

    </div>

</dialog>


{{-- =========================================
     Update Status Modal
========================================= --}}

<dialog id="report-status-modal"
        class="management-modal"
        aria-labelledby="report-status-title">

    <div class="modal-header">

        <h2 id="report-status-title"
            class="text-xl font-semibold text-heading">
            تحديث حالة البلاغ
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="report-status-modal"
                aria-label="إغلاق">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <form id="report-status-form">

        <div class="modal-body space-y-4">

            <p id="report-current-status"
               class="text-sm text-muted"></p>

            <div>

                <label for="new-report-status" class="form-label">
                    الحالة الجديدة
                </label>

                <select id="new-report-status"
                        class="form-input"
                        required></select>

            </div>

            <div class="form-warning-box">

                سيتلقى المستخدم إشعارًا عند تغيير حالة البلاغ.

            </div>

            <p id="report-status-error"
               class="form-error-box"
               role="alert"
               hidden></p>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="report-status-modal">

                إلغاء

            </button>

            <button type="submit"
                    id="save-report-status"
                    class="btn-primary">

                حفظ التغييرات

            </button>

        </div>

    </form>

</dialog>

@endsection


@push('scripts')

    @vite('resources/js/admin/bite-reports.js')

@endpush
