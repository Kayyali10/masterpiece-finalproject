
<div id="notification-wrapper" class="relative">

    {{-- Notification Bell --}}
    <button id="notification-toggle"
            type="button"
            class="header-button relative"
            aria-label="الإشعارات"
            aria-controls="notification-dropdown"
            aria-expanded="false">

        <i data-lucide="bell" class="h-5 w-5"></i>

        {{-- Unread Count --}}
        <span id="notification-badge"
              class="notification-badge"
              hidden>
            0
        </span>

    </button>


    {{-- Notification Dropdown --}}
    <section id="notification-dropdown"
             class="notification-dropdown"
             aria-label="أحدث الإشعارات"
             hidden>

        {{-- Dropdown Header --}}
        <div class="border-b border-border px-5 py-4">

            <div class="flex items-center justify-between gap-3">

                <h2 class="text-lg font-semibold text-heading">
                    الإشعارات
                </h2>

                <button id="notification-close"
                        type="button"
                        class="rounded-md p-1 text-muted
                               hover:text-heading"
                        aria-label="إغلاق الإشعارات">

                    <i data-lucide="x" class="h-5 w-5"></i>

                </button>

            </div>

            <div class="mt-2 flex flex-wrap items-center
                        justify-between gap-2">

                <p id="notification-unread-text"
                   class="text-xs text-muted"
                   aria-live="polite">

                    جارٍ تحميل الإشعارات…

                </p>

                <button id="clear-read-notifications" type="button" class="notification-action">حذف جميع الإشعارات المقروءة</button>
                <span id="dismiss-feedback" role="status" class="text-xs"></span>
                <button id="mark-all-notifications"
                        type="button"
                        class="notification-action"
                        disabled>

                    تحديد الكل كمقروء

                </button>

            </div>

        </div>


        {{-- Loading State --}}
        <div id="notification-loading"
             class="flex flex-col items-center
                    justify-center gap-3 py-10">

            <div class="h-7 w-7 animate-spin rounded-full
                        border-3 border-border
                        border-t-secondary">
            </div>

            <p class="text-sm text-muted">
                جارٍ تحميل الإشعارات…
            </p>

        </div>


        {{-- Error State --}}
        <div id="notification-error"
             class="px-5 py-8 text-center"
             hidden>

            <i data-lucide="bell"
               class="mx-auto mb-3 h-8 w-8 text-muted">
            </i>

            <p class="text-sm text-muted">
                تعذّر تحميل الإشعارات.
            </p>

            <button id="notification-retry"
                    type="button"
                    class="notification-action mt-3">

                إعادة المحاولة

            </button>

        </div>


        {{-- Empty State --}}
        <div id="notification-empty"
             class="px-5 py-10 text-center"
             hidden>

            <div class="mx-auto mb-4 flex h-14 w-14
                        items-center justify-center rounded-full
                        bg-accent text-primary">

                <i data-lucide="bell" class="h-6 w-6"></i>

            </div>

            <h3 class="font-medium text-heading">
                لا توجد إشعارات بعد
            </h3>

            <p class="mt-1 text-sm text-muted">
                ستظهر الإشعارات الجديدة هنا.
            </p>

        </div>


        {{-- Dynamic Notification List --}}
        <div id="notification-list"
             class="notification-list"
             hidden>
        </div>


        {{-- Footer --}}
        <div class="border-t border-border px-5 py-3 text-center">

            <p class="text-xs text-muted">
                تُعرض أحدث الإشعارات
            </p>

        </div>

    </section>

</div>
