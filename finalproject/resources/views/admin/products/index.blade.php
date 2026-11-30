
@extends('admin.layouts.app')

@section('title', 'Products Management')

@section('content')
{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">Products Management</h1>
        <p class="mt-2 text-sm text-muted">Manage store products, prices and inventory.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.product-categories.index') }}" class="btn-secondary">
            <i data-lucide="layers" class="h-5 w-5"></i>
            Manage Categories
        </a>
        <button id="add-product" type="button" class="btn-primary">
            <i data-lucide="plus" class="h-5 w-5"></i>
            Add Product
        </button>
    </div>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_products' => ['Total Products', 'package'],
        'active_products' => ['Active Products', 'check-circle'],
        'inactive_products' => ['Inactive Products', 'ban'],
        'low_stock_products' => ['Low Stock', 'alert-triangle'],
        'out_of_stock_products' => ['Out of Stock', 'package-x'],
        'featured_products' => ['Featured Products', 'star'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
    @foreach ($cards as $key => $card)
        <div class="dashboard-card statistics-card">
            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $card[0] }}</p>
            <h2 data-product-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>

{{-- Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">Products by Category</h2>
        <p class="mt-1 text-sm text-muted">Distribution across store categories.</p>
        <div id="product-category-chart" class="dashboard-chart mt-4"></div>
    </div>
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">Inventory Status</h2>
        <p class="mt-1 text-sm text-muted">Monitor product stock availability.</p>
        <div id="product-stock-chart" class="dashboard-chart mt-4"></div>
    </div>
</section>

{{-- Products Table --}}
<section class="dashboard-card">
    <h2 class="mb-5 text-lg font-semibold text-heading">Products Directory</h2>

    {{-- Filters --}}
    <form id="product-filters" class="management-filters">
        <div>
            <label for="product-search" class="filter-label">Search</label>
            <input id="product-search" name="search" type="search" class="form-input"
                   maxlength="200" placeholder="Product name or SKU...">
        </div>
        <div>
            <label for="category-filter" class="filter-label">Category</label>
            <select id="category-filter" name="category_id" class="form-input">
                <option value="">All Categories</option>
            </select>
        </div>
        <div>
            <label for="status-filter" class="filter-label">Status</label>
            <select id="status-filter" name="is_active" class="form-input">
                <option value="">All Statuses</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>
        <div>
            <label for="stock-filter" class="filter-label">Stock Status</label>
            <select id="stock-filter" name="stock_status" class="form-input">
                <option value="">All Stock</option>
                <option value="in_stock">In Stock</option>
                <option value="low_stock">Low Stock</option>
                <option value="out_of_stock">Out of Stock</option>
            </select>
        </div>
        <div>
            <label for="featured-filter" class="filter-label">Featured</label>
            <select id="featured-filter" name="is_featured" class="form-input">
                <option value="">All Products</option>
                <option value="1">Featured</option>
                <option value="0">Not Featured</option>
            </select>
        </div>
        <div>
            <label for="product-per-page" class="filter-label">Per Page</label>
            <select id="product-per-page" name="per_page" class="form-input">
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
        <table class="management-table products-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Featured</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="products-table-body">
                <tr>
                    <td colspan="9" class="table-state">Loading products...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="management-pagination">
        <p id="product-pagination-info" class="text-sm text-muted">Loading...</p>
        <div class="pagination-buttons">
            <button id="prev-page" class="pagination-button" disabled>
                <i data-lucide="chevron-left"></i>
            </button>
            <span id="current-page" class="px-3 text-sm">1 / 1</span>
            <button id="next-page" class="pagination-button" disabled>
                <i data-lucide="chevron-right"></i>
            </button>
        </div>
    </div>
</section>

{{-- Add / Edit Product Modal --}}
<dialog id="product-form-modal" class="management-modal management-modal-lg" aria-labelledby="product-form-title">
    <div class="modal-header">
        <div>
            <h2 id="product-form-title" class="text-xl font-semibold text-heading">Add Product</h2>
            <p class="mt-1 text-sm text-muted">Manage product information.</p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="product-form-modal" aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="product-form" enctype="multipart/form-data" novalidate>
        <div class="modal-body space-y-4">
            <input type="hidden" id="product-id">
            <div id="product-form-error" class="form-error-box" role="alert" hidden></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="product-name" class="form-label">Product Name *</label>
                    <input id="product-name" name="name" class="form-input" maxlength="200" required>
                    <p data-field-error="name" class="field-error" hidden></p>
                </div>
                <div>
                    <label for="product-sku" class="form-label">SKU *</label>
                    <input id="product-sku" name="sku" class="form-input" maxlength="50"
                           placeholder="WG-SNK-001" required>
                    <p data-field-error="sku" class="field-error" hidden></p>
                </div>
            </div>

            <div>
                <label for="product-category" class="form-label">Category *</label>
                <select id="product-category" name="category_id" class="form-input" required>
                    <option value="">Select Category</option>
                </select>
                <p data-field-error="category_id" class="field-error" hidden></p>
                <p id="category-notice" class="mt-2 text-xs text-warning" hidden></p>
            </div>

            <div>
                <label for="product-description" class="form-label">Description *</label>
                <textarea id="product-description" name="description" class="form-input"
                          rows="4" maxlength="10000" required></textarea>
                <p data-field-error="description" class="field-error" hidden></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="product-price" class="form-label">Regular Price (JOD) *</label>
                    <input id="product-price" name="price" type="number" min="0.01"
                           step="0.01" class="form-input" required>
                    <p data-field-error="price" class="field-error" hidden></p>
                </div>
                <div>
                    <label for="product-sale-price" class="form-label">Sale Price (JOD)</label>
                    <input id="product-sale-price" name="sale_price" type="number"
                           min="0.01" step="0.01" class="form-input">
                    <p data-field-error="sale_price" class="field-error" hidden></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div id="initial-stock-wrapper">
                    <label for="product-stock" class="form-label">Initial Stock</label>
                    <input id="product-stock" name="stock_quantity" type="number"
                           min="0" max="1000000" step="1" value="0" class="form-input">
                    <p data-field-error="stock_quantity" class="field-error" hidden></p>
                </div>
                <div>
                    <label for="stock-threshold" class="form-label">Low Stock Threshold</label>
                    <input id="stock-threshold" name="low_stock_threshold" type="number"
                           min="0" max="1000000" step="1" value="5" class="form-input">
                    <p data-field-error="low_stock_threshold" class="field-error" hidden></p>
                </div>
            </div>

            <div>
                <label for="usage-instructions" class="form-label">Usage Instructions</label>
                <textarea id="usage-instructions" name="usage_instructions"
                          class="form-input" rows="3" maxlength="10000"></textarea>
                <p data-field-error="usage_instructions" class="field-error" hidden></p>
            </div>

            <div>
                <label for="safety-warnings" class="form-label">Safety Warnings</label>
                <textarea id="safety-warnings" name="safety_warnings"
                          class="form-input" rows="3" maxlength="10000"></textarea>
                <p data-field-error="safety_warnings" class="field-error" hidden></p>
            </div>

            <div>
                <label for="product-image" class="form-label">Product Image</label>
                <input id="product-image" name="image" type="file"
                       accept="image/jpeg,image/png,image/webp">
                <p class="mt-2 text-xs text-muted">JPG, JPEG, PNG or WEBP — Maximum 5 MB.</p>
                <p data-field-error="image" class="field-error" hidden></p>
                <div id="product-image-preview" class="mt-3"></div>
                <button id="remove-product-image" type="button"
                        class="mt-2 text-sm text-danger" hidden>Remove Image</button>
            </div>

            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-3 text-sm text-heading">
                    <input id="product-active" name="is_active" type="checkbox"
                           class="h-4 w-4 accent-primary" checked>
                    Active Product
                </label>
                <label class="flex items-center gap-3 text-sm text-heading">
                    <input id="product-featured" name="is_featured" type="checkbox"
                           class="h-4 w-4 accent-primary">
                    Featured Product
                </label>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="product-form-modal">Cancel</button>
            <button id="save-product" type="submit" class="btn-primary">Create Product</button>
        </div>
    </form>
</dialog>

{{-- Stock Management Modal --}}
<dialog id="stock-modal" class="management-modal" aria-labelledby="stock-modal-title">
    <div class="modal-header">
        <div>
            <h2 id="stock-modal-title" class="text-xl font-semibold text-heading">Manage Stock</h2>
            <p id="stock-product-name" class="mt-1 text-sm text-muted"></p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="stock-modal" aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="stock-form">
        <div class="modal-body space-y-4">
            <input id="stock-product-id" type="hidden">
            <div id="stock-form-error" class="form-error-box" hidden></div>

            <div class="grid grid-cols-2 gap-4">
                <div class="stock-summary">
                    <p class="text-sm text-muted">Current Stock</p>
                    <h3 id="current-stock" class="mt-2 text-2xl font-semibold">0</h3>
                </div>
                <div class="stock-summary">
                    <p class="text-sm text-muted">Expected Stock</p>
                    <h3 id="expected-stock" class="mt-2 text-2xl font-semibold">0</h3>
                </div>
            </div>

            <div>
                <label for="stock-operation" class="form-label">Operation</label>
                <select id="stock-operation" class="form-input">
                    <option value="add">Add Stock</option>
                    <option value="subtract">Remove Stock</option>
                </select>
            </div>

            <div>
                <label for="stock-quantity" class="form-label">Quantity *</label>
                <input id="stock-quantity" type="number" min="1" max="1000000"
                       step="1" value="1" class="form-input" required>
            </div>

            <p class="text-xs text-muted">Stock changes are applied to the latest available quantity.</p>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="stock-modal">Cancel</button>
            <button id="save-stock" type="submit" class="btn-primary">Update Stock</button>
        </div>
    </form>
</dialog>

{{-- Product Details Modal --}}
<dialog id="product-details-modal" class="management-modal management-modal-lg" aria-labelledby="product-details-title">
    <div class="modal-header">
        <h2 id="product-details-title" class="text-xl font-semibold text-heading">Product Details</h2>
        <button type="button" class="modal-close" data-close-dialog="product-details-modal" aria-label="Close">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div id="product-details-content" class="modal-body"></div>

    <div class="modal-footer">
        <button type="button" class="btn-secondary" data-close-dialog="product-details-modal">Close</button>
    </div>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/products.js')
@endpush
