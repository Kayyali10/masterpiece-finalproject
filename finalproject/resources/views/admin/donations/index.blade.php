
@extends('admin.layouts.app')

@section('title', 'Donations Management')

@section('content')

{{-- Page Heading --}}
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
        Donations Management
    </h1>

    <p class="mt-2 text-sm text-muted">
        Monitor donations, transactions and payment performance.
    </p>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_donations' => ['Total Donations', 'hand-heart'],
        'total_donors' => ['Total Donors', 'users'],
        'success_rate' => ['Success Rate', 'percent'],
        'paid' => ['Paid Donations', 'check-circle'],
        'failed' => ['Failed Donations', 'x-circle'],
        'cancelled' => ['Cancelled Donations', 'x-circle'],
        'refunded' => ['Refunded Donations', 'wallet'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4
                sm:grid-cols-2 xl:grid-cols-4">

    @foreach ($cards as $key => $card)
        <div class="dashboard-card statistics-card">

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


{{-- Financial Summary --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            Received Amounts
        </h2>

        <p class="mt-1 text-sm text-muted">
            Paid donations grouped by currency.
        </p>

        <div id="received-amounts"
             class="mt-4 space-y-3">
            Loading...
        </div>
    </div>

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            Refunded Amounts
        </h2>

        <p class="mt-1 text-sm text-muted">
            Refunded transactions grouped by currency.
        </p>

        <div id="refunded-amounts"
             class="mt-4 space-y-3">
            Loading...
        </div>
    </div>

</section>


{{-- Monthly Chart --}}
<section class="dashboard-card mb-6">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <h2 class="text-lg font-semibold text-heading">
                Monthly Donations
            </h2>

            <p class="mt-1 text-sm text-muted">
                Received donations by month and currency.
            </p>
        </div>

        <form id="monthly-filters"
              class="flex flex-wrap items-end gap-3">

            <div>
                <label for="monthly-year" class="filter-label">
                    Year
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
                    Currency
                </label>

                <select id="monthly-currency" class="form-input">
                    <option value="JOD">JOD</option>
                </select>
            </div>

            <button type="submit" class="btn-primary">
                Apply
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
            Donations by Payment Status
        </h2>

        <div id="donation-status-chart"
             class="dashboard-chart mt-4"></div>
    </div>

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            Transactions by Payment Method
        </h2>

        <div id="payment-methods-chart"
             class="dashboard-chart mt-4"></div>
    </div>

</section>


{{-- Donations Directory --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        Donation Transactions
    </h2>

    <form id="donation-filters" class="management-filters">

        <div>
            <label for="donation-search" class="filter-label">
                Search
            </label>

            <input id="donation-search"
                   name="search"
                   type="search"
                   maxlength="255"
                   class="form-input"
                   placeholder="Donor or reference...">
        </div>

        <div>
            <label for="donation-status" class="filter-label">
                Payment Status
            </label>

            <select id="donation-status"
                    name="payment_status"
                    class="form-input">

                <option value="">All Statuses</option>
                <option value="paid">Paid</option>
                <option value="failed">Failed</option>
                <option value="cancelled">Cancelled</option>
                <option value="refunded">Refunded</option>

            </select>
        </div>

        <div>
            <label for="donation-method" class="filter-label">
                Payment Method
            </label>

            <select id="donation-method"
                    name="payment_method"
                    class="form-input">

                <option value="">All Methods</option>

            </select>
        </div>

        <div>
            <label for="donation-currency" class="filter-label">
                Currency
            </label>

            <select id="donation-currency"
                    name="currency"
                    class="form-input">

                <option value="">All Currencies</option>

            </select>
        </div>

        <div>
            <label for="donation-user" class="filter-label">
                User ID
            </label>

            <input id="donation-user"
                   name="user_id"
                   type="number"
                   min="1"
                   class="form-input"
                   placeholder="User ID">
        </div>

        <div>
            <label for="min-amount" class="filter-label">
                Minimum Amount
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
                Maximum Amount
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
                Date From
            </label>

            <input id="donation-date-from"
                   name="date_from"
                   type="date"
                   class="form-input">
        </div>

        <div>
            <label for="donation-date-to" class="filter-label">
                Date To
            </label>

            <input id="donation-date-to"
                   name="date_to"
                   type="date"
                   class="form-input">
        </div>

        <div>
            <label for="donation-sort-by" class="filter-label">
                Sort By
            </label>

            <select id="donation-sort-by"
                    name="sort_by"
                    class="form-input">

                <option value="created_at">Created Date</option>
                <option value="amount">Amount</option>
                <option value="updated_at">Last Updated</option>
                <option value="id">ID</option>

            </select>
        </div>

        <div>
            <label for="donation-sort-order" class="filter-label">
                Sort Order
            </label>

            <select id="donation-sort-order"
                    name="sort_order"
                    class="form-input">

                <option value="desc">Descending</option>
                <option value="asc">Ascending</option>

            </select>
        </div>

        <div>
            <label for="donation-per-page" class="filter-label">
                Per Page
            </label>

            <select id="donation-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>
        </div>

        <div class="flex items-end gap-2">

            <button type="submit" class="btn-primary">
                Apply
            </button>

            <button type="reset" class="btn-secondary">
                Reset
            </button>

        </div>

    </form>

    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Donor</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Payment Status</th>
                    <th>Transaction Reference</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody id="donations-table-body">
                <tr>
                    <td colspan="8" class="table-state">
                        Loading donations...
                    </td>
                </tr>
            </tbody>

        </table>

    </div>

    <div class="management-pagination">

        <p id="donations-pagination-info"
           class="text-sm text-muted">
            Loading...
        </p>

        <nav id="donations-pagination"
             class="pagination-buttons"
             aria-label="Donations pagination"></nav>

    </div>

</section>


{{-- Donation Details Modal --}}
<dialog id="donation-details-modal"
        class="management-modal management-modal-lg"
        aria-labelledby="donation-details-title">

    <div class="modal-header">

        <h2 id="donation-details-title"
            class="text-xl font-semibold text-heading">
            Donation Details
        </h2>

        <button type="button"
                id="close-donation-details"
                class="modal-close"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="donation-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                id="close-donation-modal"
                class="btn-secondary">
            Close
        </button>

    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/donations.js')
@endpush
