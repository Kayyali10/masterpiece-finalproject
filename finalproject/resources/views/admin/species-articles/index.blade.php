
@extends('admin.layouts.app')

@section('title', 'Species Articles')

@section('content')

{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
            Species Articles
        </h1>

        <p class="mt-2 text-sm text-muted">
            Manage educational wildlife articles and their content.
        </p>
    </div>

    <button id="add-article" type="button" class="btn-primary">
        <i data-lucide="plus" class="h-5 w-5"></i>
        Add Article
    </button>
</div>


{{-- Statistics --}}
@php
    $cards = [
        'total_articles' => ['Total Articles', 'book-open'],
        'total_sections' => ['Total Sections', 'layers'],
        'articles_with_sections' => ['With Sections', 'check-circle'],
        'articles_without_sections' => ['Without Sections', 'alert-circle'],
        'species_without_articles' => ['Species Without Articles', 'bug'],
        'published_species_articles' => ['Published Species Articles', 'eye'],
        'unpublished_species_articles' => ['Unpublished Species Articles', 'eye-off'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4
                sm:grid-cols-2 xl:grid-cols-4">

    @foreach ($cards as $key => $card)
        <div class="dashboard-card statistics-card">
            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}" class="h-6 w-6"></i>
            </div>

            <p class="mt-4 text-sm text-muted">
                {{ $card[0] }}
            </p>

            <h2 data-article-stat="{{ $key }}"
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
            Articles by Category
        </h2>

        <div id="articles-category-chart"
             class="dashboard-chart mt-4"></div>
    </div>

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            Article Coverage
        </h2>

        <div id="articles-coverage-chart"
             class="dashboard-chart mt-4"></div>
    </div>

</section>


{{-- Articles Table --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        Articles Directory
    </h2>

    <form id="article-filters" class="management-filters">

        <div>
            <label for="article-search" class="filter-label">
                Search
            </label>

            <input id="article-search"
                   name="search"
                   type="search"
                   maxlength="200"
                   class="form-input"
                   placeholder="Title, species or category...">
        </div>

        <div>
            <label for="article-category-filter" class="filter-label">
                Category
            </label>

            <select id="article-category-filter"
                    name="category_id"
                    class="form-input">
                <option value="">All Categories</option>
            </select>
        </div>

        <div>
            <label for="article-species-filter" class="filter-label">
                Species
            </label>

            <select id="article-species-filter"
                    name="species_id"
                    class="form-input">
                <option value="">All Species</option>
            </select>
        </div>

        <div>
            <label for="article-published-filter" class="filter-label">
                Species Publication
            </label>

            <select id="article-published-filter"
                    name="is_published"
                    class="form-input">
                <option value="">All Statuses</option>
                <option value="1">Published</option>
                <option value="0">Unpublished</option>
            </select>
        </div>

        <div>
            <label for="article-per-page" class="filter-label">
                Per Page
            </label>

            <select id="article-per-page"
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
                    <th scope="col">Article Title</th>
                    <th scope="col">Species</th>
                    <th scope="col">Category</th>
                    <th scope="col">Sections</th>
                    <th scope="col">Publication</th>
                    <th scope="col">Last Updated</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>

            <tbody id="articles-table-body">
                <tr>
                    <td colspan="8" class="table-state">
                        Loading articles...
                    </td>
                </tr>
            </tbody>

        </table>
    </div>

    <div class="management-pagination">

        <p id="articles-pagination-info"
           class="text-sm text-muted">
            Loading...
        </p>

        <nav id="articles-pagination"
             class="pagination-buttons"
             aria-label="Articles pagination"></nav>

    </div>

</section>


{{-- Add / Edit Article Modal --}}
<dialog id="article-form-modal"
        class="management-modal article-editor-modal"
        aria-labelledby="article-form-title">

    <div class="modal-header">

        <div>
            <h2 id="article-form-title"
                class="text-xl font-semibold text-heading">
                Add Article
            </h2>

            <p class="mt-1 text-sm text-muted">
                Write and manage educational article content.
            </p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="article-form-modal"
                aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>

    </div>

    <form id="article-form">

        <div class="modal-body space-y-5">

            <div id="article-form-error"
                 class="form-error-box"
                 role="alert"
                 hidden></div>

            {{-- Species --}}
            <div>
                <label for="article-species" class="form-label">
                    Species *
                </label>

                <select id="article-species"
                        name="species_id"
                        class="form-input"
                        required>
                    <option value="">Select Species</option>
                </select>

                <p id="article-species-notice"
                   class="mt-2 text-xs text-muted"></p>
            </div>

            {{-- Title --}}
            <div>
                <label for="article-title" class="form-label">
                    Article Title *
                </label>

                <input id="article-title"
                       name="title"
                       type="text"
                       maxlength="200"
                       class="form-input"
                       placeholder="Enter article title"
                       required>
            </div>

            {{-- Description --}}
            <div>
                <label for="article-description" class="form-label">
                    Article Description
                </label>

                <textarea id="article-description"
                          name="description"
                          class="form-input article-textarea"
                          rows="7"
                          maxlength="15000"
                          placeholder="Write an article introduction..."></textarea>

                <p id="description-counter"
                   class="article-counter">
                    0 / 15,000 characters
                </p>
            </div>

            {{-- Sections on Article Creation --}}
            <div id="article-create-sections">

                <div class="mb-4 flex flex-wrap items-center
                            justify-between gap-3">

                    <div>
                        <h3 class="font-semibold text-heading">
                            Article Sections
                        </h3>

                        <p id="draft-sections-counter"
                           class="mt-1 text-sm text-muted">
                            0 / 50 sections
                        </p>
                    </div>

                    <button id="add-draft-section"
                            type="button"
                            class="btn-secondary">

                        <i data-lucide="plus" class="h-4 w-4"></i>
                        Add Section

                    </button>
                </div>

                <div id="draft-sections-list"
                     class="space-y-4"></div>

            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="article-form-modal">
                Cancel
            </button>

            <button id="save-article"
                    type="submit"
                    class="btn-primary">
                Create Article
            </button>

        </div>

    </form>

</dialog>


{{-- Manage Existing Sections Modal --}}
<dialog id="sections-modal"
        class="management-modal article-editor-modal"
        aria-labelledby="sections-modal-title">

    <div class="modal-header">

        <div>
            <h2 id="sections-modal-title"
                class="text-xl font-semibold text-heading">
                Manage Sections
            </h2>

            <p id="sections-article-name"
               class="mt-1 text-sm text-muted"></p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="sections-modal"
                aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>

    </div>

    <div class="modal-body space-y-4">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <p id="sections-counter" class="text-sm text-muted">
                Loading sections...
            </p>

            <button id="add-section"
                    type="button"
                    class="btn-primary"
                    disabled>
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Section
            </button>

        </div>

        <div id="sections-error"
             class="form-error-box"
             role="alert"
             hidden></div>

        <div id="article-sections-list"
             class="space-y-3"></div>

    </div>

    <div class="modal-footer">
        <button type="button"
                class="btn-secondary"
                data-close-dialog="sections-modal">
            Close
        </button>
    </div>

</dialog>


{{-- Add / Edit Individual Section Modal --}}
<dialog id="section-form-modal"
        class="management-modal article-editor-modal"
        aria-labelledby="section-form-title">

    <div class="modal-header">

        <h2 id="section-form-title"
            class="text-xl font-semibold text-heading">
            Add Section
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="section-form-modal"
                aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>

    </div>

    <form id="section-form">

        <div class="modal-body space-y-4">

            <div id="section-form-error"
                 class="form-error-box"
                 role="alert"
                 hidden></div>

            <div>
                <label for="section-title" class="form-label">
                    Section Title *
                </label>

                <input id="section-title"
                       name="title"
                       type="text"
                       maxlength="200"
                       class="form-input"
                       required>
            </div>

            <div>
                <label for="section-content" class="form-label">
                    Section Content *
                </label>

                <textarea id="section-content"
                          name="content"
                          class="form-input article-textarea"
                          maxlength="50000"
                          rows="14"
                          required></textarea>

                <p id="section-content-counter"
                   class="article-counter">
                    0 / 50,000 characters
                </p>
            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="section-form-modal">
                Cancel
            </button>

            <button id="save-section"
                    type="submit"
                    class="btn-primary">
                Save Section
            </button>

        </div>

    </form>

</dialog>


{{-- Article Preview Modal --}}
<dialog id="article-preview-modal"
        class="management-modal article-preview-modal"
        aria-labelledby="article-preview-title">

    <div class="modal-header">

        <div>
            <h2 id="article-preview-title"
                class="text-xl font-semibold text-heading">
                Article Preview
            </h2>

            <p class="mt-1 text-sm text-muted">
                Preview the complete educational article.
            </p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="article-preview-modal"
                aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>

    </div>

    <div id="article-preview-content"
         class="modal-body"></div>

    <div class="modal-footer">
        <button type="button"
                class="btn-secondary"
                data-close-dialog="article-preview-modal">
            Close
        </button>
    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/species-articles.js')
@endpush
