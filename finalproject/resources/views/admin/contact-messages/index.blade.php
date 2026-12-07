
@extends('admin.layouts.app')

@section('title', 'رسائل التواصل')

@section('content')

{{-- Page Heading --}}
<div class="mb-6">

    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
        رسائل التواصل
    </h1>

    <p class="mt-2 text-sm text-muted">
        إدارة استفسارات المستخدمين وردود الإدارة.
    </p>

</div>


{{-- Statistics Cards --}}
@php
    $cards = [
        'total_messages' => ['إجمالي الرسائل', 'mail'],
        'unread_messages' => ['الرسائل غير المقروءة', 'mail'],
        'read_messages' => ['الرسائل المقروءة', 'mail-open'],
        'replied_messages' => ['الرسائل التي تم الرد عليها', 'reply'],
        'unanswered_messages' => ['الرسائل التي تنتظر ردًا', 'message-square'],
        'today_messages' => ['رسائل اليوم', 'calendar-days'],
        'this_month_messages' => ['هذا الشهر', 'calendar-days'],
        'total_senders' => ['إجمالي المرسلين', 'users'],
        'reply_rate' => ['معدل الرد', 'percent'],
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

            <h2 data-message-stat="{{ $key }}"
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
            الرسائل حسب الحالة
        </h2>

        <div id="message-status-chart"
             class="dashboard-chart mt-4"></div>

    </div>

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            أداء الرد على الرسائل
        </h2>

        <div id="message-reply-chart"
             class="dashboard-chart mt-4"></div>

    </div>

</section>


{{-- Messages Directory --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        صندوق الرسائل الواردة
    </h2>

    <form id="message-filters" class="management-filters">
        <div>

            <label for="message-search" class="filter-label">
                بحث
            </label>

            <input id="message-search"
                   name="search"
                   type="search"
                   maxlength="255"
                   class="form-input"
                   placeholder="ابحث بالاسم أو البريد الإلكتروني أو نص الرسالة…">

        </div>
        <div>

            <label for="message-status" class="filter-label">
                الحالة
            </label>

            <select id="message-status"
                    name="status"
                    class="form-input">

                <option value="">جميع الحالات</option>
                <option value="unread">غير مقروء</option>
                <option value="read">مقروء</option>
                <option value="replied">تم الرد</option>

            </select>

        </div>
        @component('admin.partials.advanced-filters')
<div>

            <label for="message-user" class="filter-label">
                معرّف المستخدم
            </label>

            <input id="message-user"
                   name="user_id"
                   type="number"
                   min="1"
                   class="form-input"
                   placeholder="معرّف المستخدم">

        </div>
<div>

            <label for="message-date-from" class="filter-label">
                من تاريخ
            </label>

            <input id="message-date-from"
                   name="date_from"
                   type="date"
                   class="form-input">

        </div>
<div>

            <label for="message-date-to" class="filter-label">
                إلى تاريخ
            </label>

            <input id="message-date-to"
                   name="date_to"
                   type="date"
                   class="form-input">

        </div>
<div>

            <label for="message-sort-by" class="filter-label">
                الترتيب حسب
            </label>

            <select id="message-sort-by"
                    name="sort_by"
                    class="form-input">

                <option value="created_at">تاريخ الإنشاء</option>
                <option value="updated_at">آخر تحديث</option>
                <option value="replied_at">تاريخ الرد</option>
                <option value="name">اسم المرسل</option>
                <option value="id">المعرّف</option>

            </select>

        </div>
<div>

            <label for="message-sort-order" class="filter-label">
                اتجاه الترتيب
            </label>

            <select id="message-sort-order"
                    name="sort_order"
                    class="form-input">

                <option value="desc">تنازلي</option>
                <option value="asc">تصاعدي</option>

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


    {{-- Messages Table --}}
    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>

                <tr>
                    <th>المعرّف</th>
                    <th>المرسل</th>
                    <th>الرسالة</th>
                    <th>الحالة</th>
                    <th>تاريخ الاستلام</th>
                    <th>تاريخ الرد</th>
                    <th>الإجراءات</th>
                </tr>

            </thead>

            <tbody id="messages-table-body">

                <tr>
                    <td colspan="7" class="table-state">
                        جارٍ تحميل الرسائل…
                    </td>
                </tr>

            </tbody>

        </table>

    </div>


    {{-- Pagination --}}
    <div class="management-pagination">
        <div class="page-size">

            <label for="message-per-page" class="filter-label">
                عدد النتائج في الصفحة
            </label>

            <select form="message-filters" id="message-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>

        </div>

        <p id="messages-pagination-info"
           class="text-sm text-muted">
            جارٍ التحميل…
        </p>

        <nav id="messages-pagination"
             class="pagination-buttons"
             aria-label="التنقل بين صفحات الرسائل"></nav>

    </div>

</section>


{{-- Message Details Modal --}}
<dialog id="message-details-modal"
        class="management-modal article-editor-modal"
        aria-labelledby="message-details-title">

    <div class="modal-header">

        <h2 id="message-details-title"
            class="text-xl font-semibold text-heading">
            تفاصيل الرسالة
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="message-details-modal"
                aria-label="إغلاق">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="message-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                id="reply-from-details"
                class="btn-primary"
                disabled>

            <i data-lucide="reply" class="h-4 w-4"></i>

            <span id="details-reply-label">الرد</span>

        </button>

        <button type="button"
                class="btn-secondary"
                data-close-dialog="message-details-modal">
            إغلاق
        </button>

    </div>

</dialog>


{{-- Reply / Edit Reply Modal --}}
<dialog id="reply-modal"
        class="management-modal article-editor-modal"
        aria-labelledby="reply-modal-title">

    <div class="modal-header">

        <div>

            <h2 id="reply-modal-title"
                class="text-xl font-semibold text-heading">
                الرد على الرسالة
            </h2>

            <p id="reply-recipient"
               class="mt-1 text-sm text-muted"></p>

        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="reply-modal"
                aria-label="إغلاق">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <form id="reply-form">

        <div class="modal-body space-y-5">

            <div id="reply-error"
                 class="form-error-box"
                 role="alert"
                 hidden></div>

            {{-- Original Message --}}
            <div>

                <h3 class="mb-3 font-semibold text-heading">
                    الرسالة الأصلية
                </h3>

                <div id="reply-original-message"
                     class="contact-message-content"></div>

            </div>

            {{-- Admin Reply --}}
            <div>

                <label for="admin-reply" class="form-label">
                    ردّك *
                </label>

                <textarea id="admin-reply"
                          name="admin_reply"
                          class="form-input article-textarea"
                          rows="10"
                          maxlength="10000"
                          placeholder="اكتب ردّك…"
                          required></textarea>

                <p id="reply-counter" class="article-counter">
                    ٠ / ١٠٬٠٠٠ حرف
                </p>

            </div>

            <div class="form-warning-box">

                سيتلقى المستخدم إشعارًا عند إرسال رد جديد أو تعديل رد حالي.

            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="reply-modal">
                إلغاء
            </button>

            <button type="submit"
                    id="save-reply"
                    class="btn-primary">
                إرسال الرد
            </button>

        </div>

    </form>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/contact-messages.js')
@endpush
