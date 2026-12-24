<div id="notification-bell" hidden
     data-order="{{ route('user.store.orders.index') }}" data-donation="{{ route('user.donations.history') }}"
     data-order-detail="{{ route('user.store.orders.show', 0) }}"
     data-creature-detail="{{ route('user.reports.show', ['creature', 0]) }}" data-bite-detail="{{ route('user.reports.show', ['bite', 0]) }}"
     data-report="{{ route('user.reports.history') }}" data-profile="{{ route('user.profile') }}">
    <button type="button" id="bell-toggle" class="header-icon relative" aria-label="{{ $en ? 'Notifications' : 'الإشعارات' }}" aria-expanded="false" aria-controls="bell-menu">
        <i data-lucide="bell" class="size-5"></i>
        <span id="bell-count" hidden class="absolute -end-1 -top-1 rounded-full bg-danger px-1 text-xs text-white"></span>
    </button>
    <section id="bell-menu" hidden class="absolute inset-x-2 top-full ms-auto max-h-[70dvh] max-w-sm overflow-auto rounded-card border border-border bg-surface p-4 text-heading shadow-xl sm:end-[8%]">
        <div class="flex items-center justify-between gap-2">
            <strong>{{ $en ? 'Notifications' : 'الإشعارات' }}</strong><button type="button" data-read-all class="text-sm text-secondary">{{ $en ? 'Mark all as read' : 'تحديد الكل كمقروء' }}</button>
            <button type="button" data-clear-read class="text-sm text-secondary">{{ $en ? 'Dismiss all read' : 'حذف جميع الإشعارات المقروءة' }}</button>
        </div>
        <div id="bell-list" class="my-3 grid gap-2" aria-live="polite"></div>
        <a href="{{ route('user.notifications') }}" class="text-sm font-semibold text-secondary">{{ $en ? 'View all notifications' : 'عرض جميع الإشعارات' }}</a>
    </section>
</div>

<dialog id="contact-reply" class="m-auto w-11/12 max-w-lg rounded-card bg-surface p-5 text-heading" aria-labelledby="contact-reply-title">
    <h2 id="contact-reply-title">{{ $en ? 'Contact message details' : 'تفاصيل رسالة الاتصال' }}</h2>
    <div data-details class="my-4 grid gap-2 whitespace-pre-wrap break-words" aria-live="polite"></div>
    <form method="dialog"><button class="btn-primary">{{ $en ? 'Close' : 'إغلاق' }}</button></form>
</dialog>
