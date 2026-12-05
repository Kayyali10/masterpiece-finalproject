
@extends('user.layouts.app')

@section('title', 'الموسوعة العلمية')
@section('description', 'اكتشف الكائنات البرية في الأردن وتعرف على خصائصها ودرجات خطورتها.')

@push('styles')
    @vite('resources/css/user/encyclopedia.css')
@endpush

@section('content')
    <!-- Encyclopedia Hero -->
    <section class="encyclopedia-hero">
        <div class="site-container text-center">
            <span class="encyclopedia-eyebrow">
                <i data-lucide="book-open" class="size-4"></i>
                المعرفة أساس الوقاية
            </span>

            <h1 class="mt-5 text-4xl font-extrabold text-white md:text-6xl">
                موسوعة الحياة البرية
            </h1>

            <p class="mx-auto mt-5 max-w-2xl leading-loose text-[#DFF9F0]">
                اكتشف الكائنات البرية في الأردن، وتعرّف على خصائصها
                ومواطنها ودرجات خطورتها من خلال مقالات علمية وتوعوية.
            </p>

            <div class="encyclopedia-search">
                <i data-lucide="search" class="size-5 shrink-0 text-muted"></i>

                <input id="species-search" type="search"
                    placeholder="ابحث باسم الكائن أو الاسم العلمي..."
                    aria-label="البحث عن كائن"
                    autocomplete="off" maxlength="100">
            </div>
        </div>
    </section>

    <!-- Encyclopedia Content -->
    <section class="site-section">
        <div class="site-container">

            <!-- Categories -->
            <div id="species-categories" class="category-tabs" aria-label="التصنيفات">
                <button type="button" class="category-tab is-active"
                    data-category="" aria-pressed="true">
                    جميع الكائنات
                </button>
            </div>

            <p id="categories-error" class="mt-3 text-sm text-danger" hidden>
                تعذر تحميل التصنيفات.
                <button id="retry-categories" type="button" class="underline">
                    إعادة المحاولة
                </button>
            </p>

            <!-- Filters -->
            <div class="encyclopedia-toolbar">
                <p id="species-results" class="text-sm text-muted" aria-live="polite"></p>

                <div class="flex flex-wrap items-center gap-3">
                    <select id="danger-filter" class="encyclopedia-filter"
                        aria-label="درجة الخطورة">
                        <option value="">جميع درجات الخطورة</option>
                        <option value="low">خطورة منخفضة</option>
                        <option value="medium">خطورة متوسطة</option>
                        <option value="high">خطورة عالية</option>
                        <option value="critical">خطورة حرجة</option>
                    </select>

                    <select id="species-sort" class="encyclopedia-filter"
                        aria-label="ترتيب الكائنات">
                        <option value="latest">الأحدث إضافة</option>
                        <option value="oldest">الأقدم إضافة</option>
                    </select>

                    <button id="reset-filters" type="button"
                        class="btn-secondary min-h-10 px-4 py-2">
                        إعادة ضبط
                    </button>
                </div>
            </div>

            <!-- Species Grid -->
            <div id="species-grid" class="species-grid" aria-busy="true"></div>

            <!-- Empty State -->
            <div id="species-empty" class="encyclopedia-state" hidden>
                <span class="icon-box mx-auto size-16">
                    <i data-lucide="search-x" class="size-8"></i>
                </span>

                <h2 class="mt-5 text-xl">لا توجد نتائج</h2>

                <p class="mt-3 text-sm text-muted">
                    جرّب تغيير كلمات البحث أو إزالة بعض الفلاتر.
                </p>

                <button id="empty-reset" type="button" class="btn-primary mt-6">
                    عرض جميع الكائنات
                </button>
            </div>

            <!-- Error State -->
            <div id="species-error" class="encyclopedia-state" hidden>
                <span class="icon-box mx-auto size-16">
                    <i data-lucide="wifi-off" class="size-8"></i>
                </span>

                <h2 class="mt-5 text-xl">تعذر تحميل الكائنات</h2>

                <p class="mt-3 text-sm text-muted">
                    تحقق من الاتصال وحاول مرة أخرى.
                </p>

                <button id="retry-species" type="button" class="btn-primary mt-6">
                    إعادة المحاولة
                </button>
            </div>

            <!-- Pagination -->
            <nav id="species-pagination" class="species-pagination"
                aria-label="صفحات الموسوعة" hidden>
            </nav>

            <div class="encyclopedia-notice">
                <i data-lucide="shield-alert" class="size-6 shrink-0"></i>

                <p class="text-sm leading-loose">
                    المعلومات الواردة في الموسوعة لأغراض التوعية والمعرفة.
                    انخفاض درجة الخطورة لا يعني أن لمس الكائن أو الإمساك به آمن.
                </p>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/user/encyclopedia/index.js')
@endpush
