
@extends('admin.layouts.app')

@section('title', 'إدارة التبرعات')

@section('content')

{{-- Page Heading --}}
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
        إدارة التبرعات
    </h1>

    <p class="mt-2 text-sm text-muted">
        متابعة التبرعات والعمليات وأداء الدفع.
    </p>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_donations' => ['إجمالي التبرعات', 'hand-heart'],
        'total_donors' => ['إجمالي المتبرعين', 'users'],
        'success_rate' => ['معدل النجاح', 'percent'],
        'paid' => ['التبرعات المدفوعة', 'check-circle'],
        'failed' => ['التبرعات التي فشل دفعها', 'x-circle'],
        'cancelled' => ['التبرعات الملغاة', 'x-circle'],
        'refunded' => ['التبرعات المستردة', 'wallet'],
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

            <h2 data-donation-stat="{{ $key }}"
                class="mt-2 text-3xl font-semibold text-heading">
                —
            </h2>

        </div>
    @endforeach

</section>
@endforeach


{{-- Financial Summary --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            المبالغ المستلمة
        </h2>

        <p class="mt-1 text-sm text-muted">
            التبرعات المدفوعة حسب العملة.
        </p>

        <div id="received-amounts"
             class="mt-4 space-y-3">
            جارٍ التحميل…
        </div>
    </div>

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            المبالغ المستردة
        </h2>

        <p class="mt-1 text-sm text-muted">
            العمليات المستردة حسب العملة.
        </p>

        <div id="refunded-amounts"
             class="mt-4 space-y-3">
            جارٍ التحميل…
        </div>
    </div>

</section>


{{-- Monthly Chart --}}
<section class="dashboard-card mb-6">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <h2 class="text-lg font-semibold text-heading">
                التبرعات الشهرية
            </h2>

            <p class="mt-1 text-sm text-muted">
                التبرعات المستلمة حسب الشهر والعملة.
            </p>
        </div>

        <form id="monthly-filters"
              class="flex flex-wrap items-end gap-3">

            <div>
                <label for="monthly-year" class="filter-label">
                    السنة
                </label>

                <input id="monthly-year"
                       type="number"
                       min="2000"
                       max="2100"
                       value="{{ now()->year }}"
                       class="form-input"
                       required>
            </div>

            <div>
                <label for="monthly-currency" class="filter-label">
                    العملة
                </label>

                <select id="monthly-currency" class="form-input">
                    <option value="JOD">دينار أردني</option>
                </select>
            </div>

            <button type="submit" class="btn-primary">
                تطبيق
            </button>

        </form>

    </div>

    <div id="monthly-donations-chart"
         class="dashboard-chart mt-5"></div>

</section>


{{-- Additional Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            التبرعات حسب حالة الدفع
        </h2>

        <div id="donation-status-chart"
             class="dashboard-chart mt-4"></div>
    </div>

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            العمليات حسب طريقة الدفع
        </h2>

        <div id="payment-methods-chart"
             class="dashboard-chart mt-4"></div>
    </div>

</section>


{{-- Donations Directory --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        عمليات التبرع
    </h2>

    <form id="donation-filters" class="management-filters">
        <div>
            <label for="donation-search" class="filter-label">
                بحث
            </label>

            <input id="donation-search"
                   name="search"
                   type="search"
                   maxlength="255"
                   class="form-input"
                   placeholder="ابحث بالمتبرع أو بالرقم المرجعي…">
        </div>
        <div>
            <label for="donation-status" class="filter-label">
                حالة الدفع
            </label>

            <select id="donation-status"
                    name="payment_status"
                    class="form-input">

                <option value="">جميع الحالات</option>
                <option value="paid">مدفوع</option>
                <option value="failed">فشل الدفع</option>
                <option value="cancelled">ملغى</option>
                <option value="refunded">مسترد</option>

            </select>
        </div>
        @component('admin.partials.advanced-filters')
<div>
            <label for="donation-method" class="filter-label">
                طريقة الدفع
            </label>

            <select id="donation-method"
                    name="payment_method"
                    class="form-input">

                <option value="">جميع طرق الدفع</option>

            </select>
        </div>
<div>
            <label for="donation-currency" class="filter-label">
                العملة
            </label>

            <select id="donation-currency"
                    name="currency"
                    class="form-input">

                <option value="">جميع العملات</option>

            </select>
        </div>
<div>
            <label for="donation-user" class="filter-label">
                معرّف المستخدم
            </label>

            <input id="donation-user"
                   name="user_id"
                   type="number"
                   min="1"
                   class="form-input"
                   placeholder="معرّف المستخدم">
        </div>
<div>
            <label for="min-amount" class="filter-label">
                الحد الأدنى للمبلغ
            </label>

            <input id="min-amount"
                   name="min_amount"
                   type="number"
                   min="0"
                   step="any"
                   class="form-input"
                   placeholder="0.00">
        </div>
<div>
            <label for="max-amount" class="filter-label">
                الحد الأقصى للمبلغ
            </label>

            <input id="max-amount"
                   name="max_amount"
                   type="number"
                   min="0"
                   step="any"
                   class="form-input">
        </div>
<div>
            <label for="donation-date-from" class="filter-label">
                من تاريخ
            </label>

            <input id="donation-date-from"
                   name="date_from"
                   type="date"
                   class="form-input">
        </div>
<div>
            <label for="donation-date-to" class="filter-label">
                إلى تاريخ
            </label>

            <input id="donation-date-to"
                   name="date_to"
                   type="date"
                   class="form-input">
        </div>
<div>
            <label for="donation-sort-by" class="filter-label">
                الترتيب حسب
            </label>

            <select id="donation-sort-by"
                    name="sort_by"
                    class="form-input">

                <option value="created_at">تاريخ الإنشاء</option>
                <option value="amount">المبلغ</option>
                <option value="updated_at">آخر تحديث</option>
                <option value="id">المعرّف</option>

            </select>
        </div>
<div>
            <label for="donation-sort-order" class="filter-label">
                اتجاه الترتيب
            </label>

            <select id="donation-sort-order"
                    name="sort_order"
                    class="form-input">

                <option value="desc">تنازلي</option>
                <option value="asc">تصاعدي</option>

            </select>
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

    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>
                <tr>
                    <th>المعرّف</th>
                    <th>المتبرع</th>
                    <th>المبلغ</th>
                    <th>طريقة الدفع</th>
                    <th>حالة الدفع</th>
                    <th>الرقم المرجعي للعملية</th>
                    <th>التاريخ</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>

            <tbody id="donations-table-body">
                <tr>
                    <td colspan="8" class="table-state">
                        جارٍ تحميل التبرعات…
                    </td>
                </tr>
            </tbody>

        </table>

    </div>

    <div class="management-pagination">
        <div class="page-size">
            <label for="donation-per-page" class="filter-label">
                عدد النتائج في الصفحة
            </label>

            <select form="donation-filters" id="donation-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>
        </div>

        <p id="donations-pagination-info"
           class="text-sm text-muted">
            جارٍ التحميل…
        </p>

        <nav id="donations-pagination"
             class="pagination-buttons"
             aria-label="التنقل بين صفحات التبرعات"></nav>

    </div>

</section>


{{-- Donation Details Modal --}}
<dialog id="donation-details-modal"
        class="management-modal management-modal-lg"
        aria-labelledby="donation-details-title">

    <div class="modal-header">

        <h2 id="donation-details-title"
            class="text-xl font-semibold text-heading">
            تفاصيل التبرع
        </h2>

        <button type="button"
                id="close-donation-details"
                class="modal-close"
                aria-label="إغلاق">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="donation-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                id="close-donation-modal"
                class="btn-secondary">
            إغلاق
        </button>

    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/donations.js')
@endpush
