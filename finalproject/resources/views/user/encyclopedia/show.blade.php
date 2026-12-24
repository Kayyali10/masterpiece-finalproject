
@extends('user.layouts.app')

@section('title', __('المقال العلمي'))

@push('styles')
    @vite('resources/css/user/encyclopedia.css')
@endpush

@section('content')
    <div id="species-page" data-slug="{{ $slug }}">

        <div id="reading-progress" class="reading-progress" aria-hidden="true"></div>

        <!-- Breadcrumb -->
        <div class="site-container">
            <nav class="article-breadcrumb" aria-label="{{ __('مسار الصفحة') }}">
                <a href="{{ route('user.home') }}">{{ __('الرئيسية') }}</a>
                <i data-lucide="chevron-left" class="size-4"></i>
                <a href="{{ route('user.encyclopedia.index') }}">{{ __('الموسوعة') }}</a>
                <i data-lucide="chevron-left" class="size-4"></i>
                <a id="breadcrumb-category" hidden></a><span aria-hidden="true">/</span>
                <span id="breadcrumb-species" aria-current="page">{{ __('المقال العلمي') }}</span>
            </nav>
        </div>

        <!-- Loading -->
        <div id="article-loading" class="site-container pb-16" role="status" aria-label="{{ __('جاري تحميل المقال') }}">
            <div class="skeleton h-[420px] rounded-section"></div>

            <div class="mt-8 grid gap-5 md:grid-cols-3">
                @for($i = 0; $i < 3; $i++)
                    <div class="skeleton h-24"></div>
                @endfor
            </div>

            <div class="skeleton mt-8 h-80"></div>
        </div>

        <!-- Error State -->
        <div id="article-error" class="site-container pb-16" hidden>
            <div class="encyclopedia-state">
                <span class="icon-box mx-auto size-16">
                    <i data-lucide="book-open" class="size-8"></i>
                </span>

                <h2 id="article-error-title" class="mt-5 text-2xl">{{ __('تعذر تحميل المقال') }}</h2>
                <p id="article-error-message" class="mt-3 text-muted"></p>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <button id="retry-article" type="button" class="btn-primary">{{ __('إعادة المحاولة') }}</button>

                    <a href="{{ route('user.encyclopedia.index') }}" class="btn-secondary">{{ __('العودة إلى الموسوعة') }}</a>
                </div>
            </div>
        </div>

        <div id="article-content" hidden>
            <!-- Article Cover -->
            <section class="site-container">
                <div class="article-cover">
                    <div class="specimen-photo"><span class="specimen-fallback">{{ __('لا توجد صورة') }}</span><img id="species-image" alt="" fetchpriority="high" decoding="async" hidden></div>



                    <div class="article-cover-content">
                        <span id="species-category" class="article-category"></span>

                        <h1 id="species-name" class="article-species-name" dir="auto"></h1>

                        <p id="scientific-name" class="article-scientific-name" dir="ltr"></p>
                        <p id="specimen-intro" class="specimen-intro" dir="auto"></p>
                    </div>
                </div>
            </section>

            <!-- Quick Information -->
            <section class="site-container">
                <div class="article-information">
                    <div class="article-info-card">
                        <span class="icon-box">
                            <i data-lucide="layers" class="size-6"></i>
                        </span>

                        <div>
                            <p class="text-xs text-muted">{{ __('التصنيف') }}</p>
                            <p id="info-category" class="mt-1 font-bold"></p>
                        </div>
                    </div>

                    <div class="article-info-card">
                        <span class="icon-box">
                            <i data-lucide="shield-alert" class="size-6"></i>
                        </span>

                        <div>
                            <p class="text-xs text-muted">{{ __('درجة الخطورة') }}</p>
                            <span id="info-danger" class="article-danger-label mt-1"></span>
                        </div>
                    </div>

                    <div class="article-info-card">
                        <span class="icon-box">
                            <i data-lucide="clock" class="size-6"></i>
                        </span>

                        <div>
                            <p class="text-xs text-muted">{{ __('مدة القراءة التقريبية') }}</p>
                            <p id="reading-time" class="mt-1 font-bold"></p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Scientific Article -->
            <section class="site-container article-layout">

                <aside class="article-sidebar">
                    <div class="article-sidebar-card">
                        <details id="article-toc-details" open>
                            <summary class="article-sidebar-title">
                                <span class="flex items-center gap-2">
                                    <i data-lucide="list" class="size-5 text-secondary"></i>
                                    {{ app()->getLocale() === 'en' ? 'Article Contents' : 'محتويات المقال' }}
                                </span>

                                <i data-lucide="chevron-down" class="size-4"></i>
                            </summary>

                            <nav id="article-toc" class="article-toc" aria-label="{{ __('محتويات المقال') }}"></nav>
                        </details>

                        <div class="article-actions">
                            <button id="share-article" type="button" aria-label="{{ __('مشاركة المقال') }}" title="{{ __('مشاركة المقال') }}">
                                <i data-lucide="share-2" class="size-5"></i>
                            </button>

                            <button id="copy-article-link" type="button" aria-label="{{ __('نسخ الرابط') }}" title="{{ __('نسخ الرابط') }}">
                                <i data-lucide="link" class="size-5"></i>
                            </button>

                            <button id="print-article" type="button" aria-label="{{ __('طباعة المقال') }}" title="{{ __('طباعة المقال') }}">
                                <i data-lucide="printer" class="size-5"></i>
                            </button>
                        </div>

                        <p id="article-action-result" class="mt-3 text-center text-xs text-secondary" role="status"></p>
                    </div>
                </aside>

                <article id="scientific-article" class="scientific-article">
                    <header class="article-heading">
                        <span class="section-eyebrow">{{ __('المقال العلمي') }}</span>
                        <h2 id="article-title" dir="auto"></h2>
                    </header>

                    <section id="article-introduction" class="article-section">
                        <h3>{{ __('نبذة عن الكائن') }}</h3>
                        <p id="article-description" class="article-text" dir="auto"></p>
                    </section>

                    <div id="article-sections"></div>

                    <div id="article-unavailable" class="encyclopedia-notice" hidden>
                        <i data-lucide="book-open" class="size-6 shrink-0"></i>
                        <p>{{ __('لم تتم إضافة مقال علمي لهذا الكائن بعد.') }}</p>
                    </div>

                    <!-- Safety Notice -->
                    <div class="article-safety">
                        <i data-lucide="shield-alert" class="size-7 shrink-0"></i>

                        <div>
                            <h3>{{ __('سلامتك أولويتنا') }}</h3>

                            <p class="mt-2 text-sm leading-loose">{{ __('المعلومات الواردة في الموسوعة لأغراض التوعية. لا تحاول لمس الكائن أو الإمساك به، ولا تعتمد على الصور وحدها لتحديد مدى خطورته. اطلب الرعاية الطبية الطارئة عند التعرض للدغة أفعى دون تأخير.') }}</p>
                        </div>
                    </div>

                    <a href="{{ route('user.encyclopedia.index') }}" class="btn-secondary mt-8">
                        <i data-lucide="arrow-right" class="size-4"></i>{{ __('العودة إلى الموسوعة') }}</a>
                </article>
            </section>

            <!-- Related Species -->
            <section id="related-section" class="site-container pb-20" hidden>
                <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="section-eyebrow">{{ __('واصل الاكتشاف') }}</span>
                        <h2 class="text-2xl md:text-3xl">{{ __('كائنات مشابهة') }}</h2>
                    </div>

                    <a href="{{ route('user.encyclopedia.index') }}" class="btn-secondary">{{ __('عرض جميع الكائنات') }}</a>
                </div>

                <div id="related-grid" class="species-grid"></div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/user/encyclopedia/show.js')
@endpush
