
@extends('admin.layouts.app')

@section('title', 'إدارة المدفوعات')

@section('content')
{{-- Page Heading --}}
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">إدارة المدفوعات</h1>
    <p class="mt-2 text-sm text-muted">متابعة المدفوعات والعمليات وإيرادات المتجر.</p>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_payments' => ['إجمالي المدفوعات', 'credit-card'],
        'paid_payments' => ['المدفوعات المحصّلة', 'check-circle'],
        'pending_payments' => ['المدفوعات قيد الانتظار', 'clock'],
        'failed_payments' => ['المدفوعات التي فشلت', 'x-circle'],
        'total_revenue' => ['إجمالي الإيرادات', 'wallet'],
        'refunded_amount' => ['المبلغ المسترد', 'undo-2'],
    ];
@endphp

@foreach ([array_slice($cards, 0, 4, true), array_slice($cards, 4, null, true)] as $groupIndex => $metrics)
    @continue(empty($metrics))
    <section class="{{ $groupIndex === 0 ? 'metric-grid' : 'metric-summary' }}" aria-label="{{ $groupIndex === 0 ? 'الإحصاءات الرئيسية' : 'إحصاءات إضافية' }}">
    @foreach ($metrics as $key => $card)
        <div @class([$groupIndex === 0 ? 'dashboard-card statistics-card' : 'metric-inline'])>
            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $card[0] }}</p>
            <h2 data-payment-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>
@endforeach

{{-- Monthly Revenue Chart --}}
<section class="dashboard-card mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-heading">الإيرادات الشهرية</h2>
            <p class="mt-1 text-sm text-muted">المدفوعات المحصّلة خلال السنة.</p>
        </div>
        <div>
            <select id="revenue-year" class="form-input" aria-label="سنة الإيرادات">
                @for ($year = now()->year; $year >= now()->year - 5; $year--)
                    <option value="{{ $year }}">{{ $year }}</option>
                @endfor
            </select>
        </div>
    </div>
    <div id="monthly-revenue-chart" class="dashboard-chart mt-4"></div>
</section>

{{-- Payments Table --}}
<section class="dashboard-card">
    <h2 class="mb-5 text-lg font-semibold text-heading">جميع المدفوعات</h2>

    <form id="payment-filters" class="management-filters">
        <div>
            <label for="payment-search" class="filter-label">بحث</label>
            <input id="payment-search" name="search" type="search" class="form-input"
                   maxlength="255" placeholder="ابحث برقم الطلب أو اسم العميل أو الرقم المرجعي…">
        </div>
        <div>
            <label for="status-filter" class="filter-label">حالة الدفع</label>
            <select id="status-filter" name="payment_status" class="form-input">
                <option value="">جميع الحالات</option>
                <option value="pending">قيد الانتظار</option>
                <option value="paid">مدفوع</option>
                <option value="failed">فشل الدفع</option>
                <option value="cancelled">ملغى</option>
                <option value="refunded">مسترد</option>
            </select>
        </div>
        @component('admin.partials.advanced-filters')
<div>
            <label for="method-filter" class="filter-label">طريقة الدفع</label>
            <select id="method-filter" name="payment_method" class="form-input">
                <option value="">جميع طرق الدفع</option>
                <option value="cash_on_delivery">الدفع عند الاستلام</option>
                <option value="online_payment">الدفع الإلكتروني</option>
            </select>
        </div>
<div>
            <label for="date-from" class="filter-label">من تاريخ</label>
            <input id="date-from" name="date_from" type="date" class="form-input">
        </div>
<div>
            <label for="date-to" class="filter-label">إلى تاريخ</label>
            <input id="date-to" name="date_to" type="date" class="form-input">
        </div>

        @endcomponent
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">تطبيق</button>
            <button type="reset" class="btn-secondary">إعادة ضبط</button>
        </div>
        <div class="applied-filters" aria-label="الفلاتر المطبقة"></div>
    </form>

    <div class="management-table-wrapper">
        <table class="management-table payments-table">
            <thead>
                <tr>
                    <th>المعرّف</th>
                    <th>رقم الطلب</th>
                    <th>العميل</th>
                    <th>المبلغ</th>
                    <th>طريقة الدفع</th>
                    <th>حالة الدفع</th>
                    <th>تاريخ الدفع</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody id="payments-table-body">
                <tr>
                    <td colspan="8" class="table-state">جارٍ تحميل المدفوعات…</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="management-pagination">
        <div class="page-size">
            <label for="payment-per-page" class="filter-label">عدد النتائج في الصفحة</label>
            <select form="payment-filters" id="payment-per-page" name="per_page" class="form-input">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
        <p id="payment-pagination-info" class="text-sm text-muted">جارٍ التحميل…</p>
        <div class="pagination-buttons">
            <button id="prev-page" class="pagination-button" disabled aria-label="الصفحة السابقة">
                <i data-lucide="chevron-right"></i>
            </button>
            <span id="current-page" class="px-3 text-sm">1 / 1</span>
            <button id="next-page" class="pagination-button" disabled aria-label="الصفحة التالية">
                <i data-lucide="chevron-left"></i>
            </button>
        </div>
    </div>
</section>

{{-- Payment Details Modal --}}
<dialog id="payment-details-modal" class="management-modal management-modal-lg"
        aria-labelledby="payment-details-title">
    <div class="modal-header">
        <h2 id="payment-details-title" class="text-xl font-semibold text-heading">تفاصيل الدفعة</h2>
        <button id="close-payment-modal" type="button" class="modal-close" aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div id="payment-details-content" class="modal-body space-y-5"></div>

    <div class="modal-footer">
        <button id="close-details-btn" type="button" class="btn-secondary">إغلاق</button>
    </div>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/payments.js')
@endpush
