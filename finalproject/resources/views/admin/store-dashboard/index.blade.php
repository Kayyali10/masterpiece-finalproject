
@extends('admin.layouts.app')

@section('title', 'لوحة المتجر')

@section('content')
{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">لوحة المتجر</h1>
        <p class="mt-2 text-sm text-muted">متابعة أداء المتجر والمبيعات والمخزون.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.products.index') }}" class="btn-secondary">
            <i data-lucide="package" class="h-5 w-5"></i>
            إدارة المنتجات
        </a>
        <a href="{{ route('admin.orders.index') }}" class="btn-primary">
            <i data-lucide="shopping-cart" class="h-5 w-5"></i>
            إدارة الطلبات
        </a>
    </div>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_revenue' => ['إجمالي الإيرادات', 'wallet'],
        'total_orders' => ['إجمالي الطلبات', 'shopping-cart'],
        'total_products' => ['إجمالي المنتجات', 'package'],
        'low_stock_products' => ['المخزون المنخفض والنافد', 'alert-triangle'],
        'pending_orders' => ['الطلبات قيد الانتظار', 'clock'],
        'delivered_orders' => ['الطلبات المسلّمة', 'check-check'],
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
            <h2 data-store-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>
@endforeach

{{-- Sales Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">الطلبات الشهرية</h2>
        <p class="mt-1 text-sm text-muted">طلبات العملاء خلال آخر ستة أشهر.</p>
        <div id="monthly-orders-chart" class="dashboard-chart mt-4"></div>
    </div>
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">الإيرادات الشهرية</h2>
        <p class="mt-1 text-sm text-muted">المدفوعات المحصّلة خلال آخر ستة أشهر.</p>
        <div id="monthly-revenue-chart" class="dashboard-chart mt-4"></div>
    </div>
</section>

{{-- Order & Inventory Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">الطلبات حسب الحالة</h2>
        <p class="mt-1 text-sm text-muted">توزيع طلبات العملاء حسب الحالة.</p>
        <div id="orders-status-chart" class="dashboard-chart mt-4"></div>
    </div>
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">حالة المخزون</h2>
        <p class="mt-1 text-sm text-muted">متابعة توفر مخزون المنتجات.</p>
        <div id="inventory-status-chart" class="dashboard-chart mt-4"></div>
    </div>
</section>

{{-- Top Selling Products --}}
<section class="dashboard-card mb-6">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-heading">المنتجات الأكثر مبيعًا</h2>
            <p class="mt-1 text-sm text-muted">المنتجات الأعلى مبيعًا بحسب الطلبات المسلّمة.</p>
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn-secondary">
            عرض جميع المنتجات
            <i data-lucide="chevron-left" class="h-4 w-4"></i>
        </a>
    </div>
    <div class="management-table-wrapper">
        <table class="management-table top-products-table">
            <thead>
                <tr>
                    <th>الترتيب</th>
                    <th>معرّف المنتج</th>
                    <th>اسم المنتج</th>
                    <th>الوحدات المبيعة</th>
                </tr>
            </thead>
            <tbody id="top-products-table-body">
                <tr>
                    <td colspan="4" class="table-state">جارٍ تحميل المنتجات…</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

{{-- Recent Orders --}}
<section class="dashboard-card">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-heading">آخر الطلبات</h2>
            <p class="mt-1 text-sm text-muted">أحدث طلبات العملاء وحالات دفعها.</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="btn-secondary">
            عرض جميع الطلبات
            <i data-lucide="chevron-left" class="h-4 w-4"></i>
        </a>
    </div>
    <div class="management-table-wrapper">
        <table class="management-table recent-orders-table">
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>العميل</th>
                    <th>إجمالي المبلغ</th>
                    <th>حالة الدفع</th>
                    <th>حالة الطلب</th>
                    <th>تاريخ الإنشاء</th>
                </tr>
            </thead>
            <tbody id="recent-orders-table-body">
                <tr>
                    <td colspan="6" class="table-state">جارٍ تحميل الطلبات…</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
    @vite('resources/js/admin/store-dashboard.js')
@endpush
