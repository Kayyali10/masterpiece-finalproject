
@extends('admin.layouts.app')

@section('title', 'مقالات الأنواع')

@section('content')

{{-- Page Heading --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
            مقالات الأنواع
        </h1>

        <p class="mt-2 text-sm text-muted">
            إدارة المقالات التثقيفية عن الحياة البرية ومحتواها.
        </p>
    </div>

    <button id="add-article" type="button" class="btn-primary">
        <i data-lucide="plus" class="h-5 w-5"></i>
        إضافة مقال
    </button>
</div>


{{-- Statistics --}}
@php
    $cards = [
        'total_articles' => ['إجمالي المقالات', 'book-open'],
        'total_sections' => ['إجمالي الأقسام', 'layers'],
        'articles_with_sections' => ['بها أقسام', 'check-circle'],
        'articles_without_sections' => ['بلا أقسام', 'alert-circle'],
        'species_without_articles' => ['الأنواع التي لا مقالات لها', 'bug'],
        'published_species_articles' => ['مقالات الأنواع المنشورة', 'eye'],
        'unpublished_species_articles' => ['مقالات الأنواع غير المنشورة', 'eye-off'],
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
@endforeach


{{-- Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            المقالات حسب التصنيف
        </h2>

        <div id="articles-category-chart"
             class="dashboard-chart mt-4"></div>
    </div>

    <div class="dashboard-card">
        <h2 class="text-lg font-semibold text-heading">
            تغطية المقالات للأنواع
        </h2>

        <div id="articles-coverage-chart"
             class="dashboard-chart mt-4"></div>
    </div>

</section>


{{-- Articles Table --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        دليل المقالات
    </h2>

    <form id="article-filters" class="management-filters">
        <div>
            <label for="article-search" class="filter-label">
                بحث
            </label>

            <input id="article-search"
                   name="search"
                   type="search"
                   maxlength="200"
                   class="form-input"
                   placeholder="ابحث بالعنوان أو النوع أو التصنيف…">
        </div>
        <div>
            <label for="article-category-filter" class="filter-label">
                التصنيف
            </label>

            <select id="article-category-filter"
                    name="category_id"
                    class="form-input">
                <option value="">جميع التصنيفات</option>
            </select>
        </div>
        @component('admin.partials.advanced-filters')
<div>
            <label for="article-species-filter" class="filter-label">
                الأنواع
            </label>

            <select id="article-species-filter"
                    name="species_id"
                    class="form-input">
                <option value="">جميع الأنواع</option>
            </select>
        </div>
<div>
            <label for="article-published-filter" class="filter-label">
                نشر الأنواع
            </label>

            <select id="article-published-filter"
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

    <div class="management-table-wrapper">
        <table class="management-table">

            <thead>
                <tr>
                    <th scope="col">المعرّف</th>
                    <th scope="col">عنوان المقال</th>
                    <th scope="col">الأنواع</th>
                    <th scope="col">التصنيف</th>
                    <th scope="col">الأقسام</th>
                    <th scope="col">النشر</th>
                    <th scope="col">آخر تحديث</th>
                    <th scope="col">الإجراءات</th>
                </tr>
            </thead>

            <tbody id="articles-table-body">
                <tr>
                    <td colspan="8" class="table-state">
                        جارٍ تحميل المقالات…
                    </td>
                </tr>
            </tbody>

        </table>
    </div>

    <div class="management-pagination">
        <div class="page-size">
            <label for="article-per-page" class="filter-label">
                عدد النتائج في الصفحة
            </label>

            <select form="article-filters" id="article-per-page"
                    name="per_page"
                    class="form-input">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>

        <p id="articles-pagination-info"
           class="text-sm text-muted">
            جارٍ التحميل…
        </p>

        <nav id="articles-pagination"
             class="pagination-buttons"
             aria-label="التنقل بين صفحات المقالات"></nav>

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
                إضافة مقال
            </h2>

            <p class="mt-1 text-sm text-muted">
                كتابة محتوى المقالات التثقيفية وإدارته.
            </p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="article-form-modal"
                aria-label="إغلاق">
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
                    الأنواع *
                </label>

                <select id="article-species"
                        name="species_id"
                        class="form-input"
                        required>
                    <option value="">اختر النوع</option>
                </select>

                <p id="article-species-notice"
                   class="mt-2 text-xs text-muted"></p>
            </div>

            {{-- Title --}}
            <div>
                <label for="article-title" class="form-label">
                    عنوان المقال *
                </label>

                <input id="article-title"
                       name="title"
                       type="text"
                       maxlength="200"
                       class="form-input"
                       placeholder="أدخل عنوان المقال"
                       required>
            </div>

            {{-- Description --}}
            <div>
                <label for="article-description" class="form-label">
                    وصف المقال
                </label>

                <textarea id="article-description"
                          name="description"
                          class="form-input article-textarea"
                          rows="7"
                          maxlength="15000"
                          placeholder="اكتب مقدمة المقال…"></textarea>

                <p id="description-counter"
                   class="article-counter">
                    ٠ / ١٥٬٠٠٠ حرف
                </p>
            </div>

            {{-- Sections on Article Creation --}}
            <div id="article-create-sections">

                <div class="mb-4 flex flex-wrap items-center
                            justify-between gap-3">

                    <div>
                        <h3 class="font-semibold text-heading">
                            أقسام المقال
                        </h3>

                        <p id="draft-sections-counter"
                           class="mt-1 text-sm text-muted">
                            ٠ / ٥٠ قسمًا
                        </p>
                    </div>

                    <button id="add-draft-section"
                            type="button"
                            class="btn-secondary">

                        <i data-lucide="plus" class="h-4 w-4"></i>
                        إضافة قسم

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
                إلغاء
            </button>

            <button id="save-article"
                    type="submit"
                    class="btn-primary">
                إنشاء المقال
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
                إدارة الأقسام
            </h2>

            <p id="sections-article-name"
               class="mt-1 text-sm text-muted"></p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="sections-modal"
                aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>

    </div>

    <div class="modal-body space-y-4">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <p id="sections-counter" class="text-sm text-muted">
                جارٍ تحميل الأقسام…
            </p>

            <button id="add-section"
                    type="button"
                    class="btn-primary"
                    disabled>
                <i data-lucide="plus" class="h-4 w-4"></i>
                إضافة قسم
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
            إغلاق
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
            إضافة قسم
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="section-form-modal"
                aria-label="إغلاق">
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
                    عنوان القسم *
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
                    محتوى القسم *
                </label>

                <textarea id="section-content"
                          name="content"
                          class="form-input article-textarea"
                          maxlength="50000"
                          rows="14"
                          required></textarea>

                <p id="section-content-counter"
                   class="article-counter">
                    ٠ / ٥٠٬٠٠٠ حرف
                </p>
            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="section-form-modal">
                إلغاء
            </button>

            <button id="save-section"
                    type="submit"
                    class="btn-primary">
                حفظ القسم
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
                معاينة المقال
            </h2>

            <p class="mt-1 text-sm text-muted">
                معاينة المقال التثقيفي كاملًا.
            </p>
        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="article-preview-modal"
                aria-label="إغلاق">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>

    </div>

    <div id="article-preview-content"
         class="modal-body"></div>

    <div class="modal-footer">
        <button type="button"
                class="btn-secondary"
                data-close-dialog="article-preview-modal">
            إغلاق
        </button>
    </div>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/species-articles.js')
@endpush
