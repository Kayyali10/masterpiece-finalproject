@extends('user.layouts.app')
@section('title', 'الإشعارات')
@section('content')
<section id="notification-page" class="site-container py-10" dir="rtl">
    <div class="mx-auto max-w-3xl">
        <h1 class="text-3xl font-bold">الإشعارات</h1>
        <p id="page-unread" class="my-3 text-muted" aria-live="polite"></p>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <select id="notification-filter" aria-label="تصفية الإشعارات" class="rounded-lg border border-border bg-surface p-2">
                <option value="all">جميع الإشعارات</option><option value="unread">غير المقروءة</option>
            </select>
            <button type="button" data-read-all class="btn-primary">تحديد الكل كمقروء</button>
            <button type="button" data-clear-read class="text-sm text-secondary">حذف جميع الإشعارات المقروءة</button>
        </div>
        <div id="notification-list" class="grid gap-3" aria-live="polite"></div>
        <nav id="notification-pages" hidden class="mt-5 flex items-center justify-between" aria-label="صفحات الإشعارات">
            <button type="button" id="previous-page" class="btn-primary">السابق</button>
            <span id="page-number"></span>
            <button type="button" id="next-page" class="btn-primary">التالي</button>
        </nav>
    </div>
</section>
@endsection
