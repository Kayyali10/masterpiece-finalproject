
@extends('admin.layouts.app')

@section('title', 'Orders Management')

@section('content')
{{-- Page Heading --}}
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">Orders Management</h1>
    <p class="mt-2 text-sm text-muted">Manage customer orders, delivery and order statuses.</p>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_orders' => ['Total Orders', 'shopping-cart'],
        'pending' => ['Pending Orders', 'clock'],
        'processing' => ['Processing Orders', 'package'],
        'shipped' => ['Shipped Orders', 'truck'],
        'delivered' => ['Delivered Orders', 'check-check'],
        'cancelled' => ['Cancelled Orders', 'x-circle'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
    @foreach ($cards as $key => $card)
        <div class="dashboard-card statistics-card">
            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $card[0] }}</p>
            <h2 data-order-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>

{{-- Chart --}}
<section class="dashboard-card mb-6">
    <h2 class="text-lg font-semibold text-heading">Orders by Status</h2>
    <p class="mt-1 text-sm text-muted">Distribution of customer orders by current status.</p>
    <div id="orders-status-chart" class="dashboard-chart mt-4"></div>
</section>

{{-- Orders Table --}}
<section class="dashboard-card">
    <h2 class="mb-5 text-lg font-semibold text-heading">All Orders</h2>

    <form id="order-filters" class="management-filters">
        <div>
            <label for="order-search" class="filter-label">Search</label>
            <input id="order-search" name="search" type="search" class="form-input"
                   maxlength="255" placeholder="Order number, customer or phone...">
        </div>
        <div>
            <label for="status-filter" class="filter-label">Order Status</label>
            <select id="status-filter" name="status" class="form-input">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="processing">Processing</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
        <div>
            <label for="payment-status-filter" class="filter-label">Payment Status</label>
            <select id="payment-status-filter" name="payment_status" class="form-input">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="paid">Paid</option>
                <option value="failed">Failed</option>
                <option value="cancelled">Cancelled</option>
                <option value="refunded">Refunded</option>
            </select>
        </div>
        <div>
            <label for="payment-method-filter" class="filter-label">Payment Method</label>
            <select id="payment-method-filter" name="payment_method" class="form-input">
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
            <label for="order-per-page" class="filter-label">Per Page</label>
            <select id="order-per-page" name="per_page" class="form-input">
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
        <table class="management-table orders-table">
            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total Amount</th>
                    <th>Payment Method</th>
                    <th>Payment Status</th>
                    <th>Order Status</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="orders-table-body">
                <tr>
                    <td colspan="9" class="table-state">Loading orders...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="management-pagination">
        <p id="order-pagination-info" class="text-sm text-muted">Loading...</p>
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

{{-- Order Details Modal --}}
<dialog id="order-details-modal" class="management-modal management-modal-lg"
        aria-labelledby="order-details-title">
    <div class="modal-header">
        <h2 id="order-details-title" class="text-xl font-semibold text-heading">Order Details</h2>
        <button type="button" class="modal-close" data-close-dialog="order-details-modal" aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>
    <div id="order-details-content" class="modal-body space-y-5"></div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" data-close-dialog="order-details-modal">Close</button>
    </div>
</dialog>

{{-- Update Status Modal --}}
<dialog id="order-status-modal" class="management-modal" aria-labelledby="order-status-title">
    <div class="modal-header">
        <div>
            <h2 id="order-status-title" class="text-xl font-semibold text-heading">Update Order Status</h2>
            <p id="status-order-number" class="mt-1 text-sm text-muted"></p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="order-status-modal" aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="order-status-form">
        <div class="modal-body space-y-4">
            <input id="status-order-id" type="hidden">
            <div id="status-form-error" class="form-error-box" role="alert" hidden></div>
            <div>
                <label class="form-label">Current Status</label>
                <p id="current-order-status" class="font-semibold text-heading"></p>
            </div>
            <div>
                <label for="new-order-status" class="form-label">Next Status</label>
                <select id="new-order-status" class="form-input" required></select>
            </div>
            <div id="payment-notice" class="form-warning-box" hidden></div>
            <p class="text-xs text-muted">Orders must follow the allowed status sequence.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="order-status-modal">Close</button>
            <button id="save-status" type="submit" class="btn-primary">Update Status</button>
        </div>
    </form>
</dialog>

{{-- Cancel Order Modal --}}
<dialog id="cancel-order-modal" class="management-modal" aria-labelledby="cancel-order-title">
    <div class="modal-header">
        <div>
            <h2 id="cancel-order-title" class="text-xl font-semibold text-heading">Cancel Order</h2>
            <p id="cancel-order-number" class="mt-1 text-sm text-muted"></p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="cancel-order-modal" aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="cancel-order-form">
        <div class="modal-body space-y-4">
            <input id="cancel-order-id" type="hidden">
            <div id="cancel-form-error" class="form-error-box" role="alert" hidden></div>
            <div class="form-warning-box">
                Cancelling this order will restore its reserved stock.
                This action cannot be reversed.
            </div>
            <div>
                <label for="cancellation-reason" class="form-label">Cancellation Reason *</label>
                <textarea id="cancellation-reason" class="form-input" rows="4"
                          maxlength="2000" placeholder="Enter cancellation reason..." required></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="cancel-order-modal">Close</button>
            <button id="confirm-cancel" type="submit" class="btn-danger">Cancel Order</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/orders.js')
@endpush
