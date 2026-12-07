
@extends('admin.layouts.app')

@section('title', 'إدارة الطلبات')

@section('content')
{{-- Page Heading --}}
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">إدارة الطلبات</h1>
    <p class="mt-2 text-sm text-muted">إدارة طلبات العملاء وتسليمها وحالاتها.</p>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_orders' => ['إجمالي الطلبات', 'shopping-cart'],
        'pending' => ['الطلبات قيد الانتظار', 'clock'],
        'processing' => ['الطلبات قيد التجهيز', 'package'],
        'delivered' => ['الطلبات المسلّمة', 'check-check'],
        'shipped' => ['الطلبات المشحونة', 'truck'],
        'cancelled' => ['الطلبات الملغاة', 'x-circle'],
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
            <h2 data-order-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>
@endforeach

{{-- Chart --}}
<section class="dashboard-card mb-6">
    <h2 class="text-lg font-semibold text-heading">الطلبات حسب الحالة</h2>
    <p class="mt-1 text-sm text-muted">توزيع طلبات العملاء حسب الحالة الحالية.</p>
    <div id="orders-status-chart" class="dashboard-chart mt-4"></div>
</section>

{{-- Orders Table --}}
<section class="dashboard-card">
    <h2 class="mb-5 text-lg font-semibold text-heading">جميع الطلبات</h2>

    <form id="order-filters" class="management-filters">
        <div>
            <label for="order-search" class="filter-label">بحث</label>
            <input id="order-search" name="search" type="search" class="form-input"
                   maxlength="255" placeholder="ابحث برقم الطلب أو اسم العميل أو الهاتف…">
        </div>
        <div>
            <label for="status-filter" class="filter-label">حالة الطلب</label>
            <select id="status-filter" name="status" class="form-input">
                <option value="">جميع الحالات</option>
                <option value="pending">قيد الانتظار</option>
                <option value="confirmed">مؤكد</option>
                <option value="processing">قيد التجهيز</option>
                <option value="shipped">تم الشحن</option>
                <option value="delivered">تم التسليم</option>
                <option value="cancelled">ملغى</option>
            </select>
        </div>
        @component('admin.partials.advanced-filters')
<div>
            <label for="payment-status-filter" class="filter-label">حالة الدفع</label>
            <select id="payment-status-filter" name="payment_status" class="form-input">
                <option value="">جميع الحالات</option>
                <option value="pending">قيد الانتظار</option>
                <option value="paid">مدفوع</option>
                <option value="failed">فشل الدفع</option>
                <option value="cancelled">ملغى</option>
                <option value="refunded">مسترد</option>
            </select>
        </div>
<div>
            <label for="payment-method-filter" class="filter-label">طريقة الدفع</label>
            <select id="payment-method-filter" name="payment_method" class="form-input">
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
        <table class="management-table orders-table">
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>العميل</th>
                    <th>الأصناف</th>
                    <th>إجمالي المبلغ</th>
                    <th>طريقة الدفع</th>
                    <th>حالة الدفع</th>
                    <th>حالة الطلب</th>
                    <th>تاريخ الإنشاء</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody id="orders-table-body">
                <tr>
                    <td colspan="9" class="table-state">جارٍ تحميل الطلبات…</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="management-pagination">
        <div class="page-size">
            <label for="order-per-page" class="filter-label">عدد النتائج في الصفحة</label>
            <select form="order-filters" id="order-per-page" name="per_page" class="form-input">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
        <p id="order-pagination-info" class="text-sm text-muted">جارٍ التحميل…</p>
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

{{-- Order Details Modal --}}
<dialog id="order-details-modal" class="management-modal management-modal-lg"
        aria-labelledby="order-details-title">
    <div class="modal-header">
        <h2 id="order-details-title" class="text-xl font-semibold text-heading">تفاصيل الطلب</h2>
        <button type="button" class="modal-close" data-close-dialog="order-details-modal" aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>
    <div id="order-details-content" class="modal-body space-y-5"></div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" data-close-dialog="order-details-modal">إغلاق</button>
    </div>
</dialog>

{{-- Update Status Modal --}}
<dialog id="order-status-modal" class="management-modal" aria-labelledby="order-status-title">
    <div class="modal-header">
        <div>
            <h2 id="order-status-title" class="text-xl font-semibold text-heading">تحديث حالة الطلب</h2>
            <p id="status-order-number" class="mt-1 text-sm text-muted"></p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="order-status-modal" aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="order-status-form">
        <div class="modal-body space-y-4">
            <input id="status-order-id" type="hidden">
            <div id="status-form-error" class="form-error-box" role="alert" hidden></div>
            <div>
                <label class="form-label">الحالة الحالية</label>
                <p id="current-order-status" class="font-semibold text-heading"></p>
            </div>
            <div>
                <label for="new-order-status" class="form-label">الحالة التالية</label>
                <select id="new-order-status" class="form-input" required></select>
            </div>
            <div id="payment-notice" class="form-warning-box" hidden></div>
            <p class="text-xs text-muted">يجب تحديث حالة الطلب وفق التسلسل المسموح به.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="order-status-modal">إغلاق</button>
            <button id="save-status" type="submit" class="btn-primary">تحديث الحالة</button>
        </div>
    </form>
</dialog>

{{-- Cancel Order Modal --}}
<dialog id="cancel-order-modal" class="management-modal" aria-labelledby="cancel-order-title">
    <div class="modal-header">
        <div>
            <h2 id="cancel-order-title" class="text-xl font-semibold text-heading">إلغاء الطلب</h2>
            <p id="cancel-order-number" class="mt-1 text-sm text-muted"></p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="cancel-order-modal" aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="cancel-order-form">
        <div class="modal-body space-y-4">
            <input id="cancel-order-id" type="hidden">
            <div id="cancel-form-error" class="form-error-box" role="alert" hidden></div>
            <div class="form-warning-box">
                سيؤدي إلغاء الطلب إلى إعادة الكمية المحجوزة إلى المخزون. لا يمكن التراجع عن هذا الإجراء.
            </div>
            <div>
                <label for="cancellation-reason" class="form-label">سبب الإلغاء *</label>
                <textarea id="cancellation-reason" class="form-input" rows="4"
                          maxlength="2000" placeholder="أدخل سبب الإلغاء…" required></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="cancel-order-modal">إغلاق</button>
            <button id="confirm-cancel" type="submit" class="btn-danger">إلغاء الطلب</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/orders.js')
@endpush
