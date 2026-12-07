
@extends('admin.layouts.app')

@section('title', 'إدارة المنتجات')

@section('content')
{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">إدارة المنتجات</h1>
        <p class="mt-2 text-sm text-muted">إدارة منتجات المتجر وأسعارها ومخزونها.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.product-categories.index') }}" class="btn-secondary">
            <i data-lucide="layers" class="h-5 w-5"></i>
            إدارة التصنيفات
        </a>
        <button id="add-product" type="button" class="btn-primary">
            <i data-lucide="plus" class="h-5 w-5"></i>
            إضافة منتج
        </button>
    </div>
</div>

{{-- Statistics Cards --}}
@php
    $cards = [
        'total_products' => ['إجمالي المنتجات', 'package'],
        'active_products' => ['المنتجات النشطة', 'check-circle'],
        'out_of_stock_products' => ['نفد المخزون', 'package-x'],
        'low_stock_products' => ['مخزون منخفض', 'alert-triangle'],
        'inactive_products' => ['المنتجات غير النشطة', 'ban'],
        'featured_products' => ['المنتجات المميّزة', 'star'],
    ];
@endphp

@foreach ([array_slice($cards, 0, 4, true), array_slice($cards, 4, null, true)] as $groupIndex => $metrics)
    @continue(empty($metrics))
    <section class="{{ $groupIndex === 0 ? 'metric-grid' : 'metric-summary' }}" aria-label="{{ $groupIndex === 0 ? 'الإحصاءات الرئيسية' : 'إحصاءات إضافية' }}">
    @foreach ($metrics as $key => $card)
        <div @class([$groupIndex === 0 ? 'dashboard-card statistics-card' : 'metric-inline'])>
            <div class="statistics-icon">
                <i data-lucide="{{ $card[1] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $card[0] }}</p>
            <h2 data-product-stat="{{ $key }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>
@endforeach

{{-- Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">المنتجات حسب التصنيف</h2>
        <p class="mt-1 text-sm text-muted">توزيع المنتجات على تصنيفات المتجر.</p>
        <div id="product-category-chart" class="dashboard-chart mt-4"></div>
    </div>
    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">حالة المخزون</h2>
        <p class="mt-1 text-sm text-muted">متابعة توفر مخزون المنتجات.</p>
        <div id="product-stock-chart" class="dashboard-chart mt-4"></div>
    </div>
</section>

{{-- Products Table --}}
<section class="dashboard-card">
    <h2 class="mb-5 text-lg font-semibold text-heading">دليل المنتجات</h2>

    {{-- Filters --}}
    <form id="product-filters" class="management-filters">
        <div>
            <label for="product-search" class="filter-label">بحث</label>
            <input id="product-search" name="search" type="search" class="form-input"
                   maxlength="200" placeholder="ابحث باسم المنتج أو رمز المخزون…">
        </div>
        <div>
            <label for="category-filter" class="filter-label">التصنيف</label>
            <select id="category-filter" name="category_id" class="form-input">
                <option value="">جميع التصنيفات</option>
            </select>
        </div>
        @component('admin.partials.advanced-filters')
<div>
            <label for="status-filter" class="filter-label">الحالة</label>
            <select id="status-filter" name="is_active" class="form-input">
                <option value="">جميع الحالات</option>
                <option value="1">نشط</option>
                <option value="0">غير نشط</option>
            </select>
        </div>
<div>
            <label for="stock-filter" class="filter-label">حالة المخزون</label>
            <select id="stock-filter" name="stock_status" class="form-input">
                <option value="">جميع حالات المخزون</option>
                <option value="in_stock">متوفر</option>
                <option value="low_stock">مخزون منخفض</option>
                <option value="out_of_stock">نفد المخزون</option>
            </select>
        </div>
<div>
            <label for="featured-filter" class="filter-label">مميّز</label>
            <select id="featured-filter" name="is_featured" class="form-input">
                <option value="">جميع المنتجات</option>
                <option value="1">مميّز</option>
                <option value="0">غير مميّز</option>
            </select>
        </div>

        @endcomponent
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">تطبيق</button>
            <button type="reset" class="btn-secondary">إعادة ضبط</button>
        </div>
        <div class="applied-filters" aria-label="الفلاتر المطبقة"></div>
    </form>

    <div class="management-table-wrapper">
        <table class="management-table products-table">
            <thead>
                <tr>
                    <th>المعرّف</th>
                    <th>الصورة</th>
                    <th>المنتج</th>
                    <th>التصنيف</th>
                    <th>السعر</th>
                    <th>المخزون</th>
                    <th>مميّز</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody id="products-table-body">
                <tr>
                    <td colspan="9" class="table-state">جارٍ تحميل المنتجات…</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="management-pagination">
        <div class="page-size">
            <label for="product-per-page" class="filter-label">عدد النتائج في الصفحة</label>
            <select form="product-filters" id="product-per-page" name="per_page" class="form-input">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
        <p id="product-pagination-info" class="text-sm text-muted">جارٍ التحميل…</p>
        <div class="pagination-buttons">
            <button id="prev-page" class="pagination-button" disabled>
                <i data-lucide="chevron-right"></i>
            </button>
            <span id="current-page" class="px-3 text-sm">1 / 1</span>
            <button id="next-page" class="pagination-button" disabled>
                <i data-lucide="chevron-left"></i>
            </button>
        </div>
    </div>
</section>

{{-- Add / Edit Product Modal --}}
<dialog id="product-form-modal" class="management-modal management-modal-lg" aria-labelledby="product-form-title">
    <div class="modal-header">
        <div>
            <h2 id="product-form-title" class="text-xl font-semibold text-heading">إضافة منتج</h2>
            <p class="mt-1 text-sm text-muted">إدارة معلومات المنتج.</p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="product-form-modal" aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="product-form" enctype="multipart/form-data" novalidate>
        <div class="modal-body space-y-4">
            <input type="hidden" id="product-id">
            <div id="product-form-error" class="form-error-box" role="alert" hidden></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="product-name" class="form-label">اسم المنتج *</label>
                    <input id="product-name" name="name" class="form-input" maxlength="200" required>
                    <p data-field-error="name" class="field-error" hidden></p>
                </div>
                <div>
                    <label for="product-sku" class="form-label">رمز المخزون *</label>
                    <input id="product-sku" name="sku" class="form-input" maxlength="50"
                           placeholder="WG-SNK-001" required>
                    <p data-field-error="sku" class="field-error" hidden></p>
                </div>
            </div>

            <div>
                <label for="product-category" class="form-label">التصنيف *</label>
                <select id="product-category" name="category_id" class="form-input" required>
                    <option value="">اختر التصنيف</option>
                </select>
                <p data-field-error="category_id" class="field-error" hidden></p>
                <p id="category-notice" class="mt-2 text-xs text-warning" hidden></p>
            </div>

            <div>
                <label for="product-description" class="form-label">الوصف *</label>
                <textarea id="product-description" name="description" class="form-input"
                          rows="4" maxlength="10000" required></textarea>
                <p data-field-error="description" class="field-error" hidden></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="product-price" class="form-label">السعر العادي (دينار أردني) *</label>
                    <input id="product-price" name="price" type="number" min="0.01"
                           step="0.01" class="form-input" required>
                    <p data-field-error="price" class="field-error" hidden></p>
                </div>
                <div>
                    <label for="product-sale-price" class="form-label">سعر التخفيض (دينار أردني)</label>
                    <input id="product-sale-price" name="sale_price" type="number"
                           min="0.01" step="0.01" class="form-input">
                    <p data-field-error="sale_price" class="field-error" hidden></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div id="initial-stock-wrapper">
                    <label for="product-stock" class="form-label">المخزون الأولي</label>
                    <input id="product-stock" name="stock_quantity" type="number"
                           min="0" max="1000000" step="1" value="0" class="form-input">
                    <p data-field-error="stock_quantity" class="field-error" hidden></p>
                </div>
                <div>
                    <label for="stock-threshold" class="form-label">حد المخزون المنخفض</label>
                    <input id="stock-threshold" name="low_stock_threshold" type="number"
                           min="0" max="1000000" step="1" value="5" class="form-input">
                    <p data-field-error="low_stock_threshold" class="field-error" hidden></p>
                </div>
            </div>

            <div>
                <label for="usage-instructions" class="form-label">تعليمات الاستخدام</label>
                <textarea id="usage-instructions" name="usage_instructions"
                          class="form-input" rows="3" maxlength="10000"></textarea>
                <p data-field-error="usage_instructions" class="field-error" hidden></p>
            </div>

            <div>
                <label for="safety-warnings" class="form-label">تحذيرات السلامة</label>
                <textarea id="safety-warnings" name="safety_warnings"
                          class="form-input" rows="3" maxlength="10000"></textarea>
                <p data-field-error="safety_warnings" class="field-error" hidden></p>
            </div>

            <div>
                <label for="product-image" class="form-label">صورة المنتج</label>
                <input id="product-image" name="image" type="file"
                       accept="image/jpeg,image/png,image/webp">
                <p class="mt-2 text-xs text-muted">الصيغ المتاحة JPG وJPEG وPNG وWEBP بحجم أقصى ٥ ميغابايت.</p>
                <p data-field-error="image" class="field-error" hidden></p>
                <div id="product-image-preview" class="mt-3"></div>
                <button id="remove-product-image" type="button"
                        class="mt-2 text-sm text-danger" hidden>إزالة الصورة</button>
            </div>

            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-3 text-sm text-heading">
                    <input id="product-active" name="is_active" type="checkbox"
                           class="h-4 w-4 accent-primary" checked>
                    منتج نشط
                </label>
                <label class="flex items-center gap-3 text-sm text-heading">
                    <input id="product-featured" name="is_featured" type="checkbox"
                           class="h-4 w-4 accent-primary">
                    منتج مميّز
                </label>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="product-form-modal">إلغاء</button>
            <button id="save-product" type="submit" class="btn-primary">إنشاء المنتج</button>
        </div>
    </form>
</dialog>

{{-- Stock Management Modal --}}
<dialog id="stock-modal" class="management-modal" aria-labelledby="stock-modal-title">
    <div class="modal-header">
        <div>
            <h2 id="stock-modal-title" class="text-xl font-semibold text-heading">إدارة المخزون</h2>
            <p id="stock-product-name" class="mt-1 text-sm text-muted"></p>
        </div>
        <button type="button" class="modal-close" data-close-dialog="stock-modal" aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form id="stock-form">
        <div class="modal-body space-y-4">
            <input id="stock-product-id" type="hidden">
            <div id="stock-form-error" class="form-error-box" hidden></div>

            <div class="grid grid-cols-2 gap-4">
                <div class="stock-summary">
                    <p class="text-sm text-muted">المخزون الحالي</p>
                    <h3 id="current-stock" class="mt-2 text-2xl font-semibold">0</h3>
                </div>
                <div class="stock-summary">
                    <p class="text-sm text-muted">المخزون المتوقع</p>
                    <h3 id="expected-stock" class="mt-2 text-2xl font-semibold">0</h3>
                </div>
            </div>

            <div>
                <label for="stock-operation" class="form-label">العملية</label>
                <select id="stock-operation" class="form-input">
                    <option value="add">إضافة إلى المخزون</option>
                    <option value="subtract">خصم من المخزون</option>
                </select>
            </div>

            <div>
                <label for="stock-quantity" class="form-label">العدد *</label>
                <input id="stock-quantity" type="number" min="1" max="1000000"
                       step="1" value="1" class="form-input" required>
            </div>

            <p class="text-xs text-muted">تُطبّق التغييرات على أحدث كمية متاحة في المخزون.</p>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-dialog="stock-modal">إلغاء</button>
            <button id="save-stock" type="submit" class="btn-primary">تحديث المخزون</button>
        </div>
    </form>
</dialog>

{{-- Product Details Modal --}}
<dialog id="product-details-modal" class="management-modal management-modal-lg" aria-labelledby="product-details-title">
    <div class="modal-header">
        <h2 id="product-details-title" class="text-xl font-semibold text-heading">تفاصيل المنتج</h2>
        <button type="button" class="modal-close" data-close-dialog="product-details-modal" aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div id="product-details-content" class="modal-body"></div>

    <div class="modal-footer">
        <button type="button" class="btn-secondary" data-close-dialog="product-details-modal">إغلاق</button>
    </div>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/products.js')
@endpush
