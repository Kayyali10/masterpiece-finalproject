
@extends('admin.layouts.app')

@section('title', 'Species Management')

@section('content')

{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">

    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
            Species Management
        </h1>

        <p class="mt-2 text-sm text-muted">
            Manage the WildGuard wildlife species directory.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-3">

        <a href="{{ route('admin.species-categories.index') }}"
           class="btn-secondary">

            <i data-lucide="layers" class="h-5 w-5"></i>
            Manage Categories

        </a>

        <button id="add-species"
                type="button"
                class="btn-primary">

            <i data-lucide="plus" class="h-5 w-5"></i>
            Add Species

        </button>

    </div>

</div>


{{-- Statistics Cards --}}
@php
    $cards = [
        'total_species' => ['Total Species', 'bug'],
        'published' => ['Published', 'eye'],
        'unpublished' => ['Unpublished', 'eye-off'],
        'with_articles' => ['With Articles', 'book-open'],
        'without_articles' => ['Without Articles', 'book-open'],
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

            <h2 data-species-stat="{{ $key }}"
                class="mt-2 text-3xl font-semibold text-heading">
                —
            </h2>

        </div>

    @endforeach

</section>


{{-- Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            Species by Category
        </h2>

        <p class="mt-1 text-sm text-muted">
            Distribution across all wildlife categories.
        </p>

        <div id="species-category-chart"
             class="dashboard-chart mt-4"></div>

    </div>

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            Species by Danger Level
        </h2>

        <p class="mt-1 text-sm text-muted">
            Classification by danger level.
        </p>

        <div id="species-danger-chart"
             class="dashboard-chart mt-4"></div>

    </div>

</section>


{{-- Species Table --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        Species Directory
    </h2>

    <form id="species-filters" class="management-filters">

        <div>
            <label for="species-search" class="filter-label">
                Search
            </label>

            <input id="species-search"
                   name="search"
                   type="search"
                   maxlength="150"
                   class="form-input"
                   placeholder="Name, scientific name or category...">
        </div>

        {{-- Dynamic Categories --}}
        <div>
            <label for="category-filter" class="filter-label">
                Category
            </label>

            <select id="category-filter"
                    name="category_id"
                    class="form-input">

                <option value="">All Categories</option>

            </select>
        </div>

        {{-- Danger Level --}}
        <div>
            <label for="danger-filter" class="filter-label">
                Danger Level
            </label>

            <select id="danger-filter"
                    name="danger_level"
                    class="form-input">

                <option value="">All Levels</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>

            </select>
        </div>

        {{-- Published Status --}}
        <div>
            <label for="published-filter" class="filter-label">
                Published Status
            </label>

            <select id="published-filter"
                    name="is_published"
                    class="form-input">

                <option value="">All Statuses</option>
                <option value="1">Published</option>
                <option value="0">Unpublished</option>

            </select>
        </div>

        {{-- Per Page --}}
        <div>
            <label for="species-per-page" class="filter-label">
                Per Page
            </label>

            <select id="species-per-page"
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


    {{-- Table --}}
    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Image</th>
                    <th scope="col">Species Name</th>
                    <th scope="col">Category</th>
                    <th scope="col">Danger Level</th>
                    <th scope="col">Article</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>

            <tbody id="species-table-body">
                <tr>
                    <td colspan="8" class="table-state">
                        Loading species...
                    </td>
                </tr>
            </tbody>

        </table>

    </div>


    {{-- Pagination --}}
    <div class="management-pagination">

        <p id="species-pagination-info"
           class="text-sm text-muted">
            Loading...
        </p>

        <nav id="species-pagination"
             class="pagination-buttons"
             aria-label="Species pagination"></nav>

    </div>

</section>


{{-- Add / Edit Species Modal --}}
<dialog id="species-form-modal"
        class="management-modal"
        aria-labelledby="species-form-title">

    <div class="modal-header">

        <div>

            <h2 id="species-form-title"
                class="text-xl font-semibold text-heading">
                Add Species
            </h2>

            <p class="mt-1 text-sm text-muted">
                Manage species information.
            </p>

        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="species-form-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <form id="species-form" enctype="multipart/form-data">

        <div class="modal-body space-y-4">

            <div id="species-form-error"
                 class="form-error-box"
                 role="alert"
                 hidden></div>


            {{-- Common Name --}}
            <div>

                <label for="species-name" class="form-label">
                    Common Name *
                </label>

                <input id="species-name"
                       name="name"
                       type="text"
                       class="form-input"
                       maxlength="150"
                       placeholder="Enter common name"
                       required>

                <p data-field-error="name"
                   class="field-error"
                   hidden></p>

            </div>


            {{-- Scientific Name --}}
            <div>

                <label for="scientific-name" class="form-label">
                    Scientific Name *
                </label>

                <input id="scientific-name"
                       name="scientific_name"
                       type="text"
                       class="form-input"
                       maxlength="150"
                       placeholder="Enter scientific name"
                       required>

                <p data-field-error="scientific_name"
                   class="field-error"
                   hidden></p>

            </div>


            {{-- Dynamic Category --}}
            <div>

                <label for="species-category" class="form-label">
                    Category *
                </label>

                <select id="species-category"
                        name="category_id"
                        class="form-input"
                        required>

                    <option value="">
                        Select Category
                    </option>

                </select>

                <p data-field-error="category_id"
                   class="field-error"
                   hidden></p>

                <p id="inactive-category-notice"
                   class="mt-2 text-xs text-warning"
                   hidden>

                    The current category is inactive.
                    You can keep it or select an active category.

                </p>

                <p id="no-categories-notice"
                   class="mt-2 text-xs text-danger"
                   hidden>

                    No active categories available.

                    <a href="{{ route('admin.species-categories.index') }}"
                       class="underline">

                        Manage categories

                    </a>

                </p>

            </div>


            {{-- Danger Level --}}
            <div>

                <label for="species-danger" class="form-label">
                    Danger Level *
                </label>

                <select id="species-danger"
                        name="danger_level"
                        class="form-input"
                        required>

                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>

                </select>

                <p data-field-error="danger_level"
                   class="field-error"
                   hidden></p>

            </div>


            {{-- Slug --}}
            <div id="species-slug-wrapper" hidden>

                <label for="species-slug" class="form-label">
                    Slug
                </label>

                <input id="species-slug"
                       type="text"
                       class="form-input"
                       readonly>

            </div>


            {{-- Image Upload --}}
            <div>

                <label for="species-image" class="form-label">
                    Species Image
                </label>

                <input id="species-image"
                       name="image"
                       type="file"
                       accept="image/jpeg,image/png,image/webp">

                <p class="mt-2 text-xs text-muted">

                    JPG, JPEG, PNG or WEBP — Maximum 5 MB.
                    Leave empty when editing to keep the current image.

                </p>

                <p data-field-error="image"
                   class="field-error"
                   hidden></p>

                <div id="species-image-preview"
                     class="mt-3"></div>

            </div>


            {{-- Published Status --}}
            <label class="flex items-center gap-3 text-sm text-heading">

                <input id="species-published"
                       name="is_published"
                       type="checkbox"
                       class="h-4 w-4 accent-primary">

                Publish Species

            </label>

            <p data-field-error="is_published"
               class="field-error"
               hidden></p>

        </div>


        {{-- Form Actions --}}
        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="species-form-modal">
                Cancel
            </button>

            <button id="save-species"
                    type="submit"
                    class="btn-primary">
                Create Species
            </button>

        </div>

    </form>

</dialog>


{{-- Species Details Modal --}}
<dialog id="species-details-modal"
        class="management-modal management-modal-lg"
        aria-labelledby="species-details-title">

    <div class="modal-header">

        <h2 id="species-details-title"
            class="text-xl font-semibold text-heading">
            Species Details
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="species-details-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="species-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                class="btn-secondary"
                data-close-dialog="species-details-modal">
            Close
        </button>

    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/species.js')
@endpush
