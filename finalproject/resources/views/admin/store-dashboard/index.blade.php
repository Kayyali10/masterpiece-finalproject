
@extends('admin.layouts.app')

@section('title', 'Store Dashboard')

@section('content')
{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">Store Dashboard</h1>
        <p class="mt-2 text-sm text-muted">Monitor store performance, sales and inventory.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.products.index') }}" class="btn-secondary">
            <i data-lucide="package" class="h-5 w-5"></i>
            Manage Products
        </a>
        <a href="{{ route('admin.orders.index') }}" class="btn-primary">
            <i data-lucide="shopping-cart" class="h-5 w-5"></i>
            Manage Orders
        </a>
    </div>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_products' => ['Total Products', 'package'],
        'total_orders' => ['Total Orders', 'shopping-cart'],
        'pending_orders' => ['Pending Orders', 'clock'],
        'delivered_orders' => ['Delivered Orders', 'check-check'],
        'low_stock_products' => ['Low & Out of Stock', 'alert-triangle'],
        'total_revenue' => ['Total Revenue', 'wallet'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
    @foreach ($cards as $key => $card)
        <div class="dashboard-card statistics-card">
            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $card[0] }}</p>
            <h2 data-store-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>

{{-- Sales Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">Monthly Orders</h2>
        <p class="mt-1 text-sm text-muted">Customer orders over the last six months.</p>
        <div id="monthly-orders-chart" class="dashboard-chart mt-4"></div>
    </div>
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">Monthly Revenue</h2>
        <p class="mt-1 text-sm text-muted">Collected payments over the last six months.</p>
        <div id="monthly-revenue-chart" class="dashboard-chart mt-4"></div>
    </div>
</section>

{{-- Order & Inventory Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">Orders by Status</h2>
        <p class="mt-1 text-sm text-muted">Distribution of customer order statuses.</p>
        <div id="orders-status-chart" class="dashboard-chart mt-4"></div>
    </div>
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">Inventory Status</h2>
        <p class="mt-1 text-sm text-muted">Monitor product stock availability.</p>
        <div id="inventory-status-chart" class="dashboard-chart mt-4"></div>
    </div>
</section>

{{-- Top Selling Products --}}
<section class="dashboard-card mb-6">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-heading">Top Selling Products</h2>
            <p class="mt-1 text-sm text-muted">Best performing products based on delivered orders.</p>
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn-secondary">
            View All Products
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
        </a>
    </div>
    <div class="management-table-wrapper">
        <table class="management-table top-products-table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Units Sold</th>
                </tr>
            </thead>
            <tbody id="top-products-table-body">
                <tr>
                    <td colspan="4" class="table-state">Loading products...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

{{-- Recent Orders --}}
<section class="dashboard-card">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-heading">Recent Orders</h2>
            <p class="mt-1 text-sm text-muted">Latest customer orders and payment statuses.</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="btn-secondary">
            View All Orders
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
        </a>
    </div>
    <div class="management-table-wrapper">
        <table class="management-table recent-orders-table">
            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Customer</th>
                    <th>Total Amount</th>
                    <th>Payment Status</th>
                    <th>Order Status</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody id="recent-orders-table-body">
                <tr>
                    <td colspan="6" class="table-state">Loading orders...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
    @vite('resources/js/admin/store-dashboard.js')
@endpush
