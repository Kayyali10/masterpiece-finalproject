
@extends('admin.layouts.app')

@section('title', 'Payments Management')

@section('content')
{{-- Page Heading --}}
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">Payments Management</h1>
    <p class="mt-2 text-sm text-muted">Monitor payments, transactions and store revenue.</p>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_payments' => ['Total Payments', 'credit-card'],
        'paid_payments' => ['Paid Payments', 'check-circle'],
        'pending_payments' => ['Pending Payments', 'clock'],
        'failed_payments' => ['Failed Payments', 'x-circle'],
        'total_revenue' => ['Total Revenue', 'wallet'],
        'refunded_amount' => ['Refunded Amount', 'undo-2'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
    @foreach ($cards as $key => $card)
        <div class="dashboard-card statistics-card">
            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $card[0] }}</p>
            <h2 data-payment-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>

{{-- Monthly Revenue Chart --}}
<section class="dashboard-card mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-heading">Monthly Revenue</h2>
            <p class="mt-1 text-sm text-muted">Successfully collected payments throughout the year.</p>
        </div>
        <div>
            <select id="revenue-year" class="form-input" aria-label="Revenue year">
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
    <h2 class="mb-5 text-lg font-semibold text-heading">All Payments</h2>

    <form id="payment-filters" class="management-filters">
        <div>
            <label for="payment-search" class="filter-label">Search</label>
            <input id="payment-search" name="search" type="search" class="form-input"
                   maxlength="255" placeholder="Order number, customer or reference...">
        </div>
        <div>
            <label for="status-filter" class="filter-label">Payment Status</label>
            <select id="status-filter" name="payment_status" class="form-input">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="paid">Paid</option>
                <option value="failed">Failed</option>
                <option value="cancelled">Cancelled</option>
                <option value="refunded">Refunded</option>
            </select>
        </div>
        <div>
            <label for="method-filter" class="filter-label">Payment Method</label>
            <select id="method-filter" name="payment_method" class="form-input">
                <option value="">All Methods</option>
                <option value="cash_on_delivery">Cash on Delivery</option>
                <option value="online_payment">Online Payment</option>
            </select>
        </div>
        <div>
            <label for="date-from" class="filter-label">From Date</label>
            <input id="date-from" name="date_from" type="date" class="form-input">
        </div>
        <div>
            <label for="date-to" class="filter-label">To Date</label>
            <input id="date-to" name="date_to" type="date" class="form-input">
        </div>
        <div>
            <label for="payment-per-page" class="filter-label">Per Page</label>
            <select id="payment-per-page" name="per_page" class="form-input">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Apply</button>
            <button type="reset" class="btn-secondary">Reset</button>
        </div>
    </form>

    <div class="management-table-wrapper">
        <table class="management-table payments-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Order Number</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Payment Status</th>
                    <th>Paid At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="payments-table-body">
                <tr>
                    <td colspan="8" class="table-state">Loading payments...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="management-pagination">
        <p id="payment-pagination-info" class="text-sm text-muted">Loading...</p>
        <div class="pagination-buttons">
            <button id="prev-page" class="pagination-button" disabled aria-label="Previous page">
                <i data-lucide="chevron-left"></i>
            </button>
            <span id="current-page" class="px-3 text-sm">1 / 1</span>
            <button id="next-page" class="pagination-button" disabled aria-label="Next page">
                <i data-lucide="chevron-right"></i>
            </button>
        </div>
    </div>
</section>

{{-- Payment Details Modal --}}
<dialog id="payment-details-modal" class="management-modal management-modal-lg"
        aria-labelledby="payment-details-title">
    <div class="modal-header">
        <h2 id="payment-details-title" class="text-xl font-semibold text-heading">Payment Details</h2>
        <button id="close-payment-modal" type="button" class="modal-close" aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div id="payment-details-content" class="modal-body space-y-5"></div>

    <div class="modal-footer">
        <button id="close-details-btn" type="button" class="btn-secondary">Close</button>
    </div>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/payments.js')
@endpush
