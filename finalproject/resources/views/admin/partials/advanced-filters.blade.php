        <button type="button" class="btn-secondary advanced-trigger" popovertarget="advanced-filters">
            <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            تصفية متقدمة <span data-filter-count></span>
        </button>
        <section id="advanced-filters" popover role="dialog" aria-label="تصفية متقدمة">
            <header><strong>تصفية متقدمة</strong><button type="button" class="header-button" popovertarget="advanced-filters" popovertargetaction="hide" aria-label="إغلاق">×</button></header>
            <div class="advanced-fields">
{{ $slot }}
            </div>
            <footer><button type="submit" class="btn-primary">تطبيق الفلاتر</button><button type="reset" class="btn-secondary">إعادة ضبط</button></footer>
        </section>