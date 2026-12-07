
@extends('admin.layouts.app')

@section('title', 'تصنيفات الأنواع')

@section('content')

{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">

    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
            تصنيفات الأنواع
        </h1>

        <p class="mt-2 text-sm text-muted">
            إدارة تصنيفات الحياة البرية والتحكم في إتاحتها.
        </p>
    </div>

    <button id="add-category" type="button" class="btn-primary">
        <i data-lucide="plus" class="h-5 w-5"></i>
        إضافة تصنيف
    </button>

</div>


{{-- Statistics Cards --}}
@php
    $cards = [
        'total_categories' => ['إجمالي التصنيفات', 'layers'],
        'active_categories' => ['التصنيفات النشطة', 'check-circle'],
        'inactive_categories' => ['التصنيفات غير النشطة', 'x-circle'],
        'categories_with_species' => ['تضم أنواعًا', 'bug'],
        'empty_categories' => ['التصنيفات الفارغة', 'folder'],
    ];
@endphp

@foreach ([array_slice($cards, 0, 4, true), array_slice($cards, 4, null, true)] as $groupIndex => $metrics)
    @continue(empty($metrics))
    <section class="{{ $groupIndex === 0 ? 'metric-grid' : 'metric-summary' }}" aria-label="{{ $groupIndex === 0 ? 'الإحصاءات الرئيسية' : 'إحصاءات إضافية' }}">
    @foreach ($metrics as $key => $card)
        <div @class([$groupIndex === 0 ? 'dashboard-card statistics-card' : 'metric-inline'])>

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
@endforeach


{{-- Categories Chart --}}
<section class="dashboard-card mb-6">

    <h2 class="text-lg font-semibold text-heading">
        الأنواع حسب التصنيف
    </h2>

    <p class="mt-1 text-sm text-muted">
        عدد الأنواع المرتبطة بكل تصنيف.
    </p>

    <div id="categories-chart"
         class="dashboard-chart mt-4"></div>

</section>


{{-- Categories Table --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        جميع التصنيفات
    </h2>

    <form id="category-filters" class="management-filters">

        <div>
            <label for="category-search" class="filter-label">
                بحث
            </label>

            <input id="category-search"
                   name="search"
                   type="search"
                   maxlength="50"
                   class="form-input"
                   placeholder="ابحث بالاسم أو بمعرّف الرابط…">
        </div>

        <div>
            <label for="category-status-filter" class="filter-label">
                الحالة
            </label>

            <select id="category-status-filter"
                    name="is_active"
                    class="form-input">

                <option value="">جميع الحالات</option>
                <option value="1">نشط</option>
                <option value="0">غير نشط</option>

            </select>
        </div>



        <div class="flex items-end gap-2">

            <button type="submit" class="btn-primary">
                تطبيق
            </button>

            <button type="reset" class="btn-secondary">
                إعادة ضبط
            </button>

        </div>

    </form>

    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>
                <tr>
                    <th scope="col">المعرّف</th>
                    <th scope="col">اسم التصنيف</th>
                    <th scope="col">معرّف الرابط</th>
                    <th scope="col">عدد الأنواع</th>
                    <th scope="col">الحالة</th>
                    <th scope="col">تاريخ الإنشاء</th>
                    <th scope="col">الإجراءات</th>
                </tr>
            </thead>

            <tbody id="categories-table-body">
                <tr>
                    <td colspan="7" class="table-state">
                        جارٍ تحميل التصنيفات…
                    </td>
                </tr>
            </tbody>

        </table>

    </div>

    <div class="management-pagination">
        <div class="page-size">
            <label for="category-per-page" class="filter-label">
                عدد النتائج في الصفحة
            </label>

            <select form="category-filters" id="category-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>
        </div>

        <p id="categories-pagination-info"
           class="text-sm text-muted">
            جارٍ التحميل…
        </p>

        <nav id="categories-pagination"
             class="pagination-buttons"
             aria-label="التنقل بين صفحات التصنيفات"></nav>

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
                إضافة تصنيف
            </h2>

            <p class="mt-1 text-sm text-muted">
                إدارة معلومات التصنيف.
            </p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="category-form-modal"
                aria-label="إغلاق">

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
                    اسم التصنيف *
                </label>

                <input id="category-name"
                       name="name"
                       type="text"
                       maxlength="50"
                       class="form-input"
                       placeholder="أدخل اسم التصنيف"
                       required>

                <p id="category-name-error"
                   class="field-error"
                   hidden></p>

            </div>

            <div id="category-slug-wrapper" hidden>

                <label for="category-slug" class="form-label">
                    معرّف الرابط
                </label>

                <input id="category-slug"
                       type="text"
                       class="form-input"
                       readonly>

                <p class="mt-2 text-xs text-muted">
                    يُحافَظ على معرّف الرابط الأصلي عند التعديل.
                </p>

            </div>

            <label class="flex items-center gap-3 text-sm text-heading">

                <input id="category-active"
                       type="checkbox"
                       class="h-4 w-4 accent-primary"
                       checked>

                تصنيف نشط

            </label>

            <div class="form-warning-box">

                يتعذّر إسناد الأنواع الجديدة إلى تصنيفات غير نشطة. تبقى الأنواع الحالية متاحة.

            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="category-form-modal">
                إلغاء
            </button>

            <button id="save-category"
                    type="submit"
                    class="btn-primary">
                إنشاء التصنيف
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
            تفاصيل التصنيف
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="category-details-modal"
                aria-label="إغلاق">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="category-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                class="btn-secondary"
                data-close-dialog="category-details-modal">
            إغلاق
        </button>

    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/species-categories.js')
@endpush
