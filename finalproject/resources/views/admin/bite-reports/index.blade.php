
@extends('admin.layouts.app')

@section('title', 'Bite Reports')

@section('content')

{{-- Page Heading --}}
<div class="mb-6">

    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
        Bite Reports
    </h1>

    <p class="mt-2 text-sm text-muted">
        Monitor and manage reported bite incidents.
    </p>

</div>


{{-- =========================================
     Statistics Cards
========================================= --}}

@php

    $cards = [
        'total_reports' => ['Total Reports', 'heart-pulse'],
        'pending' => ['Pending', 'clock'],
        'under_review' => ['Under Review', 'search'],
        'reviewed' => ['Reviewed', 'check-circle'],
        'closed' => ['Closed', 'check-check'],
        'medical_received' => ['Received Medical Care', 'heart-pulse'],
        'medical_not_received' => ['No Medical Care', 'alert-circle'],
        'medical_unknown' => ['Unknown Medical Care', 'help-circle'],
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

            <h2 data-report-stat="{{ $key }}"
                class="mt-2 text-3xl font-semibold text-heading">
                —
            </h2>

        </div>

    @endforeach

</section>


{{-- =========================================
     Charts
========================================= --}}

<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            Reports by Creature Type
        </h2>

        <div id="report-types-chart"
             class="dashboard-chart mt-4"></div>

    </div>

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            Reports by Governorate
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
        All Bite Reports
    </h2>


    {{-- Filters --}}

    <form id="reports-filters" class="management-filters">

        {{-- Search --}}
        <div>

            <label for="report-search" class="filter-label">
                Search
            </label>

            <input id="report-search"
                   name="search"
                   type="search"
                   maxlength="255"
                   class="form-input"
                   placeholder="Search reports...">

        </div>


        {{-- Status --}}
        <div>

            <label for="report-status" class="filter-label">
                Status
            </label>

            <select id="report-status"
                    name="status"
                    class="form-input">

                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="under_review">Under Review</option>
                <option value="reviewed">Reviewed</option>
                <option value="closed">Closed</option>

            </select>

        </div>


        {{-- Creature Type --}}
        <div>

            <label for="report-creature" class="filter-label">
                Creature Type
            </label>

            <select id="report-creature"
                    name="creature_type"
                    class="form-input">

                <option value="">All Types</option>

            </select>

        </div>


        {{-- Governorate --}}
        <div>

            <label for="report-governorate" class="filter-label">
                Governorate
            </label>

            <select id="report-governorate"
                    name="governorate"
                    class="form-input">

                <option value="">All Governorates</option>

            </select>

        </div>


        {{-- Medical Care --}}
        <div>

            <label for="medical-care" class="filter-label">
                Medical Care
            </label>

            <select id="medical-care"
                    name="received_medical_care"
                    class="form-input">

                <option value="">All</option>
                <option value="1">Received</option>
                <option value="0">Not Received</option>

            </select>

        </div>


        {{-- Incident From --}}
        <div>

            <label for="report-from" class="filter-label">
                Incident From
            </label>

            <input id="report-from"
                   name="from_date"
                   type="date"
                   class="form-input">

        </div>


        {{-- Incident To --}}
        <div>

            <label for="report-to" class="filter-label">
                Incident To
            </label>

            <input id="report-to"
                   name="to_date"
                   type="date"
                   class="form-input">

        </div>


        {{-- Per Page --}}
        <div>

            <label for="reports-per-page" class="filter-label">
                Per Page
            </label>

            <select id="reports-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>

        </div>


        {{-- Filter Actions --}}
        <div class="flex items-end gap-2">

            <button type="submit" class="btn-primary">
                Apply
            </button>

            <button type="reset" class="btn-secondary">
                Reset
            </button>

        </div>

    </form>


    {{-- Reports Table --}}

    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>

                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Reported By</th>
                    <th scope="col">Creature Type</th>
                    <th scope="col">Location</th>
                    <th scope="col">Incident Date</th>
                    <th scope="col">Medical Care</th>
                    <th scope="col">Status</th>
                    <th scope="col">Submitted Date</th>
                    <th scope="col">Actions</th>
                </tr>

            </thead>

            <tbody id="reports-table-body">

                <tr>

                    <td colspan="9" class="table-state">
                        Loading reports...
                    </td>

                </tr>

            </tbody>

        </table>

    </div>


    {{-- Pagination --}}

    <div class="management-pagination">

        <p id="reports-pagination-info"
           class="text-sm text-muted">
            Loading...
        </p>

        <nav id="reports-pagination"
             class="pagination-buttons"
             aria-label="Reports pagination"></nav>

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
            Bite Report Details
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="report-details-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="report-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                class="btn-secondary"
                data-close-dialog="report-details-modal">

            Close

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
            Update Report Status
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="report-status-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <form id="report-status-form">

        <div class="modal-body space-y-4">

            <p id="report-current-status"
               class="text-sm text-muted"></p>

            <div>

                <label for="new-report-status" class="form-label">
                    New Status
                </label>

                <select id="new-report-status"
                        class="form-input"
                        required></select>

            </div>

            <div class="form-warning-box">

                The user will receive a notification when
                the report status changes.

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

                Cancel

            </button>

            <button type="submit"
                    id="save-report-status"
                    class="btn-primary">

                Save Changes

            </button>

        </div>

    </form>

</dialog>

@endsection


@push('scripts')

    @vite('resources/js/admin/bite-reports.js')

@endpush
