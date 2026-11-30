
@extends('admin.layouts.app')

@section('title', 'Product Categories')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Product Categories</h1>
            <p class="text-muted mt-1">Manage and organize your store categories.</p>
        </div>
        <button id="addCategoryBtn" class="btn-primary">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Add Category
        </button>
    </div>

    {{-- Statistics Cards --}}
@php
    $statistics = [
        ['id' => 'totalCategories', 'label' => 'Total Categories', 'icon' => 'layers'],
        ['id' => 'activeCategories', 'label' => 'Active Categories', 'icon' => 'check-circle'],
        ['id' => 'inactiveCategories', 'label' => 'Inactive Categories', 'icon' => 'ban'],
        ['id' => 'categoriesWithProducts', 'label' => 'With Products', 'icon' => 'package'],
        ['id' => 'emptyCategories', 'label' => 'Empty Categories', 'icon' => 'folder-open'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
    @foreach ($statistics as $stat)
        <div class="dashboard-card statistics-card">
            <div class="statistics-icon">
                <i data-lucide="{{ $stat['icon'] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $stat['label'] }}</p>
            <h2 id="{{ $stat['id'] }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>

    {{-- Charts --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="dashboard-card xl:col-span-2">
            <h3 class="font-semibold mb-4">Products by Category</h3>
            <div id="productsByCategoryChart" class="dashboard-chart"></div>
        </div>
        <div class="dashboard-card">
            <h3 class="font-semibold mb-4">Category Status</h3>
            <div id="categoryStatusChart" class="dashboard-chart"></div>
        </div>
    </div>

    {{-- Categories Management --}}
    <div class="dashboard-card space-y-5">
        <div>
            <h3 class="text-lg font-semibold">All Product Categories</h3>
            <p class="text-muted text-sm">View and manage store categories.</p>
        </div>

        {{-- Filters --}}
        <div class="management-filters grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="searchInput" class="filter-label">Search</label>
                <input id="searchInput" class="form-input" placeholder="Search categories...">
            </div>
            <div>
                <label for="statusFilter" class="filter-label">Status</label>
                <select id="statusFilter" class="form-input">
                    <option value="">All Statuses</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>
            <div>
                <label for="perPageFilter" class="filter-label">Per Page</label>
                <select id="perPageFilter" class="form-input">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
            </div>
        </div>

        {{-- Table --}}
        <div class="management-table-wrapper">
            <table class="management-table product-categories-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="categoriesTableBody">
                    <tr>
                        <td colspan="6" class="text-center py-8">Loading categories...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="management-pagination">
            <p id="paginationInfo" class="text-muted text-sm"></p>
            <div class="pagination-buttons">
                <button id="prevPageBtn" class="pagination-button" disabled>
                    <i data-lucide="chevron-left"></i>
                </button>
                <span id="currentPage" class="px-3 text-sm">1 / 1</span>
                <button id="nextPageBtn" class="pagination-button" disabled>
                    <i data-lucide="chevron-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Create / Edit Modal --}}
<dialog id="categoryModal" class="management-modal">
    <form id="categoryForm" novalidate>
        <div class="modal-header">
            <h3 id="modalTitle" class="text-lg font-semibold">Add Category</h3>
            <button type="button" id="closeModalBtn" class="modal-close" aria-label="Close">
                <i data-lucide="x"></i>
            </button>
        </div>

        <div class="modal-body space-y-4">
            <input type="hidden" id="categoryId">
            <div id="formError" class="form-error-box hidden"></div>

            <div>
                <label for="categoryName" class="form-label">Category Name *</label>
                <input id="categoryName" name="name" class="form-input"
                       maxlength="150" placeholder="Enter category name" required>
                <p class="field-error" data-error="name"></p>
            </div>

            <div>
                <label for="categoryDescription" class="form-label">Description</label>
                <textarea id="categoryDescription" name="description" class="form-input"
                          rows="4" maxlength="10000" placeholder="Enter category description"></textarea>
                <p class="field-error" data-error="description"></p>
            </div>

            <div>
                <label for="categoryImage" class="form-label">Category Image</label>
                <div id="imagePreviewWrapper" class="hidden mb-3">
                    <img id="imagePreview" class="category-image-preview" alt="Category preview">
                </div>
                <input type="file" id="categoryImage" name="image" class="form-input"
                       accept="image/jpeg,image/png,image/webp">
                <p class="text-muted text-xs mt-2">JPG, PNG or WEBP. Maximum 5 MB.</p>
                <p class="field-error" data-error="image"></p>
                <button type="button" id="removeImageBtn"
                        class="hidden text-red-500 text-sm mt-2">
                    Remove Image
                </button>
            </div>

            <div>
                <label for="categoryStatus" class="form-label">Status</label>
                <select id="categoryStatus" name="is_active" class="form-input">
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
                <p class="field-error" data-error="is_active"></p>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" id="cancelModalBtn" class="btn-secondary">Cancel</button>
            <button type="submit" id="saveCategoryBtn" class="btn-primary">Save Category</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/product-categories.js')
@endpush
