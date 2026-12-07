
@extends('admin.layouts.app')

@section('title', 'إدارة الأنواع')

@section('content')

{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">

    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
            إدارة الأنواع
        </h1>

        <p class="mt-2 text-sm text-muted">
            إدارة دليل أنواع الحياة البرية في WildGuard.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-3">

        <a href="{{ route('admin.species-categories.index') }}"
           class="btn-secondary">

            <i data-lucide="layers" class="h-5 w-5"></i>
            إدارة التصنيفات

        </a>

        <button id="add-species"
                type="button"
                class="btn-primary">

            <i data-lucide="plus" class="h-5 w-5"></i>
            إضافة نوع

        </button>

    </div>

</div>


{{-- Statistics Cards --}}
@php
    $cards = [
        'total_species' => ['إجمالي الأنواع', 'bug'],
        'published' => ['منشور', 'eye'],
        'unpublished' => ['غير منشور', 'eye-off'],
        'with_articles' => ['لها مقالات', 'book-open'],
        'without_articles' => ['بلا مقالات', 'book-open'],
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

            <h2 data-species-stat="{{ $key }}"
                class="mt-2 text-3xl font-semibold text-heading">
                —
            </h2>

        </div>

    @endforeach

</section>
@endforeach


{{-- Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            الأنواع حسب التصنيف
        </h2>

        <p class="mt-1 text-sm text-muted">
            توزيع الأنواع على تصنيفات الحياة البرية.
        </p>

        <div id="species-category-chart"
             class="dashboard-chart mt-4"></div>

    </div>

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            الأنواع حسب مستوى الخطورة
        </h2>

        <p class="mt-1 text-sm text-muted">
            التصنيف حسب مستوى الخطورة.
        </p>

        <div id="species-danger-chart"
             class="dashboard-chart mt-4"></div>

    </div>

</section>


{{-- Species Table --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        دليل الأنواع
    </h2>

    <form id="species-filters" class="management-filters">
        <div>
            <label for="species-search" class="filter-label">
                بحث
            </label>

            <input id="species-search"
                   name="search"
                   type="search"
                   maxlength="150"
                   class="form-input"
                   placeholder="ابحث بالاسم أو الاسم العلمي أو التصنيف…">
        </div>
        <div>
            <label for="category-filter" class="filter-label">
                التصنيف
            </label>

            <select id="category-filter"
                    name="category_id"
                    class="form-input">

                <option value="">جميع التصنيفات</option>

            </select>
        </div>
        @component('admin.partials.advanced-filters')
<div>
            <label for="danger-filter" class="filter-label">
                مستوى الخطورة
            </label>

            <select id="danger-filter"
                    name="danger_level"
                    class="form-input">

                <option value="">جميع المستويات</option>
                <option value="low">منخفض</option>
                <option value="medium">متوسط</option>
                <option value="high">مرتفع</option>
                <option value="critical">حرج</option>

            </select>
        </div>
<div>
            <label for="published-filter" class="filter-label">
                حالة النشر
            </label>

            <select id="published-filter"
                    name="is_published"
                    class="form-input">

                <option value="">جميع الحالات</option>
                <option value="1">منشور</option>
                <option value="0">غير منشور</option>

            </select>
        </div>

        @endcomponent
        <div class="flex items-end gap-2">

            <button type="submit" class="btn-primary">
                تطبيق
            </button>

            <button type="reset" class="btn-secondary">
                إعادة ضبط
            </button>

        </div>
        <div class="applied-filters" aria-label="الفلاتر المطبقة"></div>
    </form>


    {{-- Table --}}
    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>
                <tr>
                    <th scope="col">المعرّف</th>
                    <th scope="col">الصورة</th>
                    <th scope="col">اسم النوع</th>
                    <th scope="col">التصنيف</th>
                    <th scope="col">مستوى الخطورة</th>
                    <th scope="col">المقال</th>
                    <th scope="col">الحالة</th>
                    <th scope="col">الإجراءات</th>
                </tr>
            </thead>

            <tbody id="species-table-body">
                <tr>
                    <td colspan="8" class="table-state">
                        جارٍ تحميل الأنواع…
                    </td>
                </tr>
            </tbody>

        </table>

    </div>


    {{-- Pagination --}}
    <div class="management-pagination">
        <div class="page-size">
            <label for="species-per-page" class="filter-label">
                عدد النتائج في الصفحة
            </label>

            <select form="species-filters" id="species-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>
        </div>

        <p id="species-pagination-info"
           class="text-sm text-muted">
            جارٍ التحميل…
        </p>

        <nav id="species-pagination"
             class="pagination-buttons"
             aria-label="التنقل بين صفحات الأنواع"></nav>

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
                إضافة نوع
            </h2>

            <p class="mt-1 text-sm text-muted">
                إدارة معلومات النوع.
            </p>

        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="species-form-modal"
                aria-label="إغلاق">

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
                    الاسم الشائع *
                </label>

                <input id="species-name"
                       name="name"
                       type="text"
                       class="form-input"
                       maxlength="150"
                       placeholder="أدخل الاسم الشائع"
                       required>

                <p data-field-error="name"
                   class="field-error"
                   hidden></p>

            </div>


            {{-- Scientific Name --}}
            <div>

                <label for="scientific-name" class="form-label">
                    الاسم العلمي *
                </label>

                <input id="scientific-name"
                       name="scientific_name"
                       type="text"
                       class="form-input"
                       maxlength="150"
                       placeholder="أدخل الاسم العلمي"
                       required>

                <p data-field-error="scientific_name"
                   class="field-error"
                   hidden></p>

            </div>


            {{-- Dynamic Category --}}
            <div>

                <label for="species-category" class="form-label">
                    التصنيف *
                </label>

                <select id="species-category"
                        name="category_id"
                        class="form-input"
                        required>

                    <option value="">
                        اختر التصنيف
                    </option>

                </select>

                <p data-field-error="category_id"
                   class="field-error"
                   hidden></p>

                <p id="inactive-category-notice"
                   class="mt-2 text-xs text-warning"
                   hidden>

                    التصنيف الحالي غير نشط. يمكنك الإبقاء عليه أو اختيار تصنيف نشط.

                </p>

                <p id="no-categories-notice"
                   class="mt-2 text-xs text-danger"
                   hidden>

                    لا توجد تصنيفات نشطة متاحة.

                    <a href="{{ route('admin.species-categories.index') }}"
                       class="underline">

                        إدارة التصنيفات

                    </a>

                </p>

            </div>


            {{-- Danger Level --}}
            <div>

                <label for="species-danger" class="form-label">
                    مستوى الخطورة *
                </label>

                <select id="species-danger"
                        name="danger_level"
                        class="form-input"
                        required>

                    <option value="low">منخفض</option>
                    <option value="medium">متوسط</option>
                    <option value="high">مرتفع</option>
                    <option value="critical">حرج</option>

                </select>

                <p data-field-error="danger_level"
                   class="field-error"
                   hidden></p>

            </div>


            {{-- Slug --}}
            <div id="species-slug-wrapper" hidden>

                <label for="species-slug" class="form-label">
                    معرّف الرابط
                </label>

                <input id="species-slug"
                       type="text"
                       class="form-input"
                       readonly>

            </div>


            {{-- Image Upload --}}
            <div>

                <label for="species-image" class="form-label">
                    صورة النوع
                </label>

                <input id="species-image"
                       name="image"
                       type="file"
                       accept="image/jpeg,image/png,image/webp">

                <p class="mt-2 text-xs text-muted">

                    الصيغ المتاحة JPG وJPEG وPNG وWEBP بحجم أقصى ٥ ميغابايت. اترك الحقل فارغًا عند التعديل للإبقاء على الصورة الحالية.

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

                نشر النوع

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
                إلغاء
            </button>

            <button id="save-species"
                    type="submit"
                    class="btn-primary">
                إنشاء النوع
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
            تفاصيل النوع
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="species-details-modal"
                aria-label="إغلاق">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="species-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                class="btn-secondary"
                data-close-dialog="species-details-modal">
            إغلاق
        </button>

    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/species.js')
@endpush
