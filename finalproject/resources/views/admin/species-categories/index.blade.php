
@extends('admin.layouts.app')

@section('title', 'Species Categories')

@section('content')

{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">

    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
            Species Categories
        </h1>

        <p class="mt-2 text-sm text-muted">
            Manage wildlife categories and their availability.
        </p>
    </div>

    <button id="add-category" type="button" class="btn-primary">
        <i data-lucide="plus" class="h-5 w-5"></i>
        Add Category
    </button>

</div>


{{-- Statistics Cards --}}
@php
    $cards = [
        'total_categories' => ['Total Categories', 'layers'],
        'active_categories' => ['Active Categories', 'check-circle'],
        'inactive_categories' => ['Inactive Categories', 'x-circle'],
        'categories_with_species' => ['With Species', 'bug'],
        'empty_categories' => ['Empty Categories', 'folder'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4
                sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">

    @foreach ($cards as $key => $card)

        <div class="dashboard-card statistics-card">

            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}"
                   class="h-6 w-6"></i>
            </div>

            <p class="mt-4 text-sm text-muted">
                {{ $card[0] }}
            </p>

            <h2 data-category-stat="{{ $key }}"
                class="mt-2 text-3xl font-semibold text-heading">
                —
            </h2>

        </div>

    @endforeach

</section>


{{-- Categories Chart --}}
<section class="dashboard-card mb-6">

    <h2 class="text-lg font-semibold text-heading">
        Species by Category
    </h2>

    <p class="mt-1 text-sm text-muted">
        Number of species associated with each category.
    </p>

    <div id="categories-chart"
         class="dashboard-chart mt-4"></div>

</section>


{{-- Categories Table --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        All Categories
    </h2>

    <form id="category-filters" class="management-filters">

        <div>
            <label for="category-search" class="filter-label">
                Search
            </label>

            <input id="category-search"
                   name="search"
                   type="search"
                   maxlength="50"
                   class="form-input"
                   placeholder="Search name or slug...">
        </div>

        <div>
            <label for="category-status-filter" class="filter-label">
                Status
            </label>

            <select id="category-status-filter"
                    name="is_active"
                    class="form-input">

                <option value="">All Statuses</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>

            </select>
        </div>

        <div>
            <label for="category-per-page" class="filter-label">
                Per Page
            </label>

            <select id="category-per-page"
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
                    <th scope="col">ID</th>
                    <th scope="col">Category Name</th>
                    <th scope="col">Slug</th>
                    <th scope="col">Species Count</th>
                    <th scope="col">Status</th>
                    <th scope="col">Created Date</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>

            <tbody id="categories-table-body">
                <tr>
                    <td colspan="7" class="table-state">
                        Loading categories...
                    </td>
                </tr>
            </tbody>

        </table>

    </div>

    <div class="management-pagination">

        <p id="categories-pagination-info"
           class="text-sm text-muted">
            Loading...
        </p>

        <nav id="categories-pagination"
             class="pagination-buttons"
             aria-label="Categories pagination"></nav>

    </div>

</section>


{{-- Add / Edit Category Modal --}}
<dialog id="category-form-modal"
        class="management-modal"
        aria-labelledby="category-form-title">

    <div class="modal-header">

        <div>
            <h2 id="category-form-title"
                class="text-xl font-semibold text-heading">
                Add Category
            </h2>

            <p class="mt-1 text-sm text-muted">
                Manage category information.
            </p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="category-form-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <form id="category-form">

        <div class="modal-body space-y-4">

            <div id="category-form-error"
                 class="form-error-box"
                 role="alert"
                 hidden></div>

            <div>

                <label for="category-name" class="form-label">
                    Category Name *
                </label>

                <input id="category-name"
                       name="name"
                       type="text"
                       maxlength="50"
                       class="form-input"
                       placeholder="Enter category name"
                       required>

                <p id="category-name-error"
                   class="field-error"
                   hidden></p>

            </div>

            <div id="category-slug-wrapper" hidden>

                <label for="category-slug" class="form-label">
                    Slug
                </label>

                <input id="category-slug"
                       type="text"
                       class="form-input"
                       readonly>

                <p class="mt-2 text-xs text-muted">
                    The original slug is preserved when editing.
                </p>

            </div>

            <label class="flex items-center gap-3 text-sm text-heading">

                <input id="category-active"
                       type="checkbox"
                       class="h-4 w-4 accent-primary"
                       checked>

                Active Category

            </label>

            <div class="form-warning-box">

                Inactive categories cannot be assigned to new
                species. Existing species remain available.

            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="category-form-modal">
                Cancel
            </button>

            <button id="save-category"
                    type="submit"
                    class="btn-primary">
                Create Category
            </button>

        </div>

    </form>

</dialog>


{{-- Category Details Modal --}}
<dialog id="category-details-modal"
        class="management-modal management-modal-lg"
        aria-labelledby="category-details-title">

    <div class="modal-header">

        <h2 id="category-details-title"
            class="text-xl font-semibold text-heading">
            Category Details
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="category-details-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="category-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                class="btn-secondary"
                data-close-dialog="category-details-modal">
            Close
        </button>

    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/species-categories.js')
@endpush
