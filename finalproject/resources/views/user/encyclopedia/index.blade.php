
@extends('user.layouts.app')

@section('title', app()->getLocale() === 'en' ? 'Wildlife Encyclopedia' : 'الموسوعة العلمية')
@section('description', 'اكتشف الكائنات البرية في الأردن وتعرف على خصائصها ودرجات خطورتها.')

@push('styles')
    @vite('resources/css/user/encyclopedia.css')
@endpush

@section('content')
    @php($en = app()->getLocale() === 'en')
    <section class="encyclopedia-hero" aria-labelledby="encyclopedia-title">
        <img class="encyclopedia-landscape" src="{{ asset('assets/user/images/hero/hero-poster.webp') }}"
             alt="" fetchpriority="high">
        <div class="site-container">
            <div class="encyclopedia-intro">
                <span class="encyclopedia-eyebrow" lang="en">WildGuard Encyclopedia</span>
                <h1 id="encyclopedia-title">
                    @if ($en)
                        Discover Jordan’s <em>Wildlife</em>
                    @else
                        الموسوعة العلمية<br>للحياة البرية <em>في الأردن</em>
                    @endif
                </h1>
                <p>{{ $en ? "Explore Jordan's wildlife, its characteristics, natural habitats, behavior, and safety information." : 'اكتشف الكائنات البرية في الأردن، وتعرّف على خصائصها وموائلها وسلوكها وطرق التعامل الآمن معها.' }}</p>
                <label class="encyclopedia-search">
                    <input id="species-search" type="search"
                        placeholder="{{ $en ? 'Search for a species or scientific name...' : 'ابحث عن كائن، أو اسم علمي...' }}"
                        aria-label="{{ $en ? 'Search species' : 'البحث عن كائن' }}"
                        autocomplete="off" maxlength="100">
                    <i data-lucide="search" aria-hidden="true"></i>
                </label>
                <div id="species-shortcuts" hidden>
                    <span>{{ $en ? 'Try searching for' : 'جرّب البحث عن' }}</span>
                </div>
            </div>
        </div>
    </section>

    <section class="encyclopedia-explore">
        <div class="site-container">

            <!-- Categories -->
            <div id="species-categories" class="category-tabs" aria-label="{{ $en ? 'Categories' : 'التصنيفات' }}"></div>

            <p id="categories-error" class="mt-3 text-sm text-danger" hidden>
                {{ $en ? 'Could not load categories.' : 'تعذر تحميل التصنيفات.' }}
                <button id="retry-categories" type="button" class="underline">
                    {{ $en ? 'Retry' : 'إعادة المحاولة' }}
                </button>
            </p>

            <div class="explorer-intro">
                <header class="explore-heading">
                    <span class="encyclopedia-eyebrow" lang="en">Explore Species</span>
                    <h2>{{ $en ? 'Explore Wildlife Species' : 'استكشف الكائنات' }}</h2>
                    <p>{{ $en ? 'Explore species profiles to learn about their habitats, identifying features and risk levels.' : 'تصفّح الكائنات البرية في موسوعة WildGuard واكتشف خصائصها العلمية وموائلها ومستويات خطورتها.' }}</p>
                </header>
                <div class="encyclopedia-toolbar">
                    <label>
                        <i data-lucide="layers" aria-hidden="true"></i>
                        <select id="category-filter" aria-label="{{ $en ? 'Category' : 'التصنيف' }}">
                            <option value="">{{ $en ? 'All categories' : 'جميع التصنيفات' }}</option>
                        </select>
                    </label>
                    <label>
                        <i data-lucide="triangle-alert" aria-hidden="true"></i>
                        <select id="danger-filter" aria-label="{{ $en ? 'Risk level' : 'درجة الخطورة' }}">
                            <option value="">{{ $en ? 'All risk levels' : 'جميع درجات الخطورة' }}</option>
                            <option value="low">{{ $en ? 'Low risk' : 'خطورة منخفضة' }}</option>
                            <option value="medium">{{ $en ? 'Medium risk' : 'خطورة متوسطة' }}</option>
                            <option value="high">{{ $en ? 'High risk' : 'خطورة عالية' }}</option>
                            <option value="critical">{{ $en ? 'Critical risk' : 'خطورة حرجة' }}</option>
                        </select>
                    </label>
                    <label>
                        <i data-lucide="arrow-down-up" aria-hidden="true"></i>
                        <select id="species-sort" aria-label="{{ $en ? 'Sort species' : 'ترتيب الكائنات' }}">
                            <option value="latest">{{ $en ? 'Newest first' : 'الأحدث إضافة' }}</option>
                            <option value="oldest">{{ $en ? 'Oldest first' : 'الأقدم إضافة' }}</option>
                        </select>
                    </label>
                    <button id="reset-filters" type="button" class="btn-primary">
                        <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                        {{ $en ? 'Reset' : 'إعادة ضبط' }}
                    </button>
                </div>
            </div>
            <p id="species-results" class="my-4 text-sm text-muted" aria-live="polite"></p>

            <div id="species-grid" class="species-grid" aria-busy="true"></div>

            <!-- Empty State -->
            <div id="species-empty" class="encyclopedia-state" hidden>
                <span class="icon-box mx-auto size-16">
                    <i data-lucide="search-x" class="size-8"></i>
                </span>

                <h2 class="mt-5 text-xl">{{ $en ? 'No results' : 'لا توجد نتائج' }}</h2>

                <p class="mt-3 text-sm text-muted">
                    {{ $en ? 'Try another name or remove a filter.' : 'جرّب تغيير كلمات البحث أو إزالة بعض الفلاتر.' }}
                </p>

                <button id="empty-reset" type="button" class="btn-primary mt-6">
                    {{ $en ? 'Show all species' : 'عرض جميع الكائنات' }}
                </button>
            </div>

            <!-- Error State -->
            <div id="species-error" class="encyclopedia-state" hidden>
                <span class="icon-box mx-auto size-16">
                    <i data-lucide="wifi-off" class="size-8"></i>
                </span>

                <h2 class="mt-5 text-xl">{{ $en ? 'Could not load species' : 'تعذر تحميل الكائنات' }}</h2>

                <p class="mt-3 text-sm text-muted">
                    {{ $en ? 'Check your connection and try again.' : 'تحقق من الاتصال وحاول مرة أخرى.' }}
                </p>

                <button id="retry-species" type="button" class="btn-primary mt-6">
                    {{ $en ? 'Retry' : 'إعادة المحاولة' }}
                </button>
            </div>

            <!-- Pagination -->
            <nav id="species-pagination" class="species-pagination"
                aria-label="{{ $en ? 'Encyclopedia pages' : 'صفحات الموسوعة' }}" hidden>
            </nav>

            <div class="encyclopedia-notice">
                <i data-lucide="shield-alert" class="size-6 shrink-0"></i>

                <p class="text-sm leading-loose">
                    @if ($en)
                        This encyclopedia is for education and awareness. Even a low risk level does not mean an animal is safe to touch or handle.
                    @else
                        المعلومات الواردة في الموسوعة لأغراض التوعية والمعرفة.
                    انخفاض درجة الخطورة لا يعني أن لمس الكائن أو الإمساك به آمن.
                    @endif
                </p>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/user/encyclopedia/index.js')
@endpush
