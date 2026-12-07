
@extends('admin.layouts.app')

@section('title', 'تصنيفات المنتجات')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">تصنيفات المنتجات</h1>
            <p class="text-muted mt-1">إدارة تصنيفات المتجر وتنظيمها.</p>
        </div>
        <button id="addCategoryBtn" class="btn-primary">
            <i data-lucide="plus" class="w-5 h-5"></i>
            إضافة تصنيف
        </button>
    </div>

    {{-- Statistics Cards --}}
@php
    $statistics = [
        ['id' => 'totalCategories', 'label' => 'إجمالي التصنيفات', 'icon' => 'layers'],
        ['id' => 'activeCategories', 'label' => 'التصنيفات النشطة', 'icon' => 'check-circle'],
        ['id' => 'inactiveCategories', 'label' => 'التصنيفات غير النشطة', 'icon' => 'ban'],
        ['id' => 'categoriesWithProducts', 'label' => 'تضم منتجات', 'icon' => 'package'],
        ['id' => 'emptyCategories', 'label' => 'التصنيفات الفارغة', 'icon' => 'folder-open'],
    ];
@endphp

@foreach ([array_slice($statistics, 0, 4, true), array_slice($statistics, 4, null, true)] as $groupIndex => $metrics)
    @continue(empty($metrics))
    <section class="{{ $groupIndex === 0 ? 'metric-grid' : 'metric-summary' }}" aria-label="{{ $groupIndex === 0 ? 'الإحصاءات الرئيسية' : 'إحصاءات إضافية' }}">
    @foreach ($metrics as $stat)
        <div @class([$groupIndex === 0 ? 'dashboard-card statistics-card' : 'metric-inline'])>
            <div class="statistics-icon">
                <i data-lucide="{{ $stat['icon'] }}" class="h-6 w-6"></i>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $stat['label'] }}</p>
            <h2 id="{{ $stat['id'] }}" class="mt-2 text-3xl font-semibold text-heading">—</h2>
        </div>
    @endforeach
</section>
@endforeach

    {{-- Charts --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="dashboard-card xl:col-span-2">
            <h3 class="font-semibold mb-4">المنتجات حسب التصنيف</h3>
            <div id="productsByCategoryChart" class="dashboard-chart"></div>
        </div>
        <div class="dashboard-card">
            <h3 class="font-semibold mb-4">حالة التصنيف</h3>
            <div id="categoryStatusChart" class="dashboard-chart"></div>
        </div>
    </div>

    {{-- Categories Management --}}
    <div class="dashboard-card space-y-5">
        <div>
            <h3 class="text-lg font-semibold">جميع تصنيفات المنتجات</h3>
            <p class="text-muted text-sm">عرض تصنيفات المتجر وإدارتها.</p>
        </div>

        {{-- Filters --}}
        <div class="management-filters grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="searchInput" class="filter-label">بحث</label>
                <input id="searchInput" class="form-input" placeholder="ابحث في التصنيفات…">
            </div>
            <div>
                <label for="statusFilter" class="filter-label">الحالة</label>
                <select id="statusFilter" class="form-input">
                    <option value="">جميع الحالات</option>
                    <option value="1">نشط</option>
                    <option value="0">غير نشط</option>
                </select>
            </div>
            <div>
                <label for="perPageFilter" class="filter-label">عدد النتائج في الصفحة</label>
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
                        <th>التصنيف</th>
                        <th>معرّف الرابط</th>
                        <th>المنتجات</th>
                        <th>الحالة</th>
                        <th>تاريخ الإنشاء</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="categoriesTableBody">
                    <tr>
                        <td colspan="6" class="text-center py-8">جارٍ تحميل التصنيفات…</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="management-pagination">
            <p id="paginationInfo" class="text-muted text-sm"></p>
            <div class="pagination-buttons">
                <button id="prevPageBtn" class="pagination-button" disabled>
                    <i data-lucide="chevron-right"></i>
                </button>
                <span id="currentPage" class="px-3 text-sm">1 / 1</span>
                <button id="nextPageBtn" class="pagination-button" disabled>
                    <i data-lucide="chevron-left"></i>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Create / Edit Modal --}}
<dialog id="categoryModal" class="management-modal">
    <form id="categoryForm" novalidate>
        <div class="modal-header">
            <h3 id="modalTitle" class="text-lg font-semibold">إضافة تصنيف</h3>
            <button type="button" id="closeModalBtn" class="modal-close" aria-label="إغلاق">
                <i data-lucide="x"></i>
            </button>
        </div>

        <div class="modal-body space-y-4">
            <input type="hidden" id="categoryId">
            <div id="formError" class="form-error-box hidden"></div>

            <div>
                <label for="categoryName" class="form-label">اسم التصنيف *</label>
                <input id="categoryName" name="name" class="form-input"
                       maxlength="150" placeholder="أدخل اسم التصنيف" required>
                <p class="field-error" data-error="name"></p>
            </div>

            <div>
                <label for="categoryDescription" class="form-label">الوصف</label>
                <textarea id="categoryDescription" name="description" class="form-input"
                          rows="4" maxlength="10000" placeholder="أدخل وصف التصنيف"></textarea>
                <p class="field-error" data-error="description"></p>
            </div>

            <div>
                <label for="categoryImage" class="form-label">صورة التصنيف</label>
                <div id="imagePreviewWrapper" class="hidden mb-3">
                    <img id="imagePreview" class="category-image-preview" alt="معاينة صورة التصنيف">
                </div>
                <input type="file" id="categoryImage" name="image" class="form-input"
                       accept="image/jpeg,image/png,image/webp">
                <p class="text-muted text-xs mt-2">الصيغ المتاحة JPG وPNG وWEBP بحجم أقصى ٥ ميغابايت.</p>
                <p class="field-error" data-error="image"></p>
                <button type="button" id="removeImageBtn"
                        class="hidden text-red-500 text-sm mt-2">
                    إزالة الصورة
                </button>
            </div>

            <div>
                <label for="categoryStatus" class="form-label">الحالة</label>
                <select id="categoryStatus" name="is_active" class="form-input">
                    <option value="1">نشط</option>
                    <option value="0">غير نشط</option>
                </select>
                <p class="field-error" data-error="is_active"></p>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" id="cancelModalBtn" class="btn-secondary">إلغاء</button>
            <button type="submit" id="saveCategoryBtn" class="btn-primary">حفظ التصنيف</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/admin/product-categories.js')
@endpush
