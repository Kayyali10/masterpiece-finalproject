
@extends('user.layouts.app')

@section('title', 'التعرف الذكي على الكائنات')
@section('description', 'استكشف الكائنات البرية باستخدام تقنية التعرف الذكي على الصور.')

@push('styles')
    @vite('resources/css/user/identification.css')
@endpush

@section('content')
    <section class="identify-hero">
        <div class="site-container text-center">
            <span class="identify-hero-icon">
                <i data-lucide="scan-line" class="size-10"></i>
            </span>

            <p class="mt-5 font-english font-semibold text-[#19D39A]">
                WildGuard AI
            </p>

            <h1 class="mt-4 text-4xl font-extrabold text-white md:text-6xl">
                اكتشف الكائنات من حولك
            </h1>

            <p class="mx-auto mt-5 max-w-2xl leading-loose text-[#DFF9F0]">
                ارفع صورة للكائن، ودع الذكاء الاصطناعي يساعدك على التعرف
                على هويته المحتملة واستكشاف المعلومات العلمية المتعلقة به.
            </p>
        </div>
    </section>

    <section class="site-section">
        <div class="site-container">
            <div class="identify-workspace">

                <div class="identify-upload-card">
                    <div class="mb-6 flex items-center justify-between gap-4">
                        <h2 class="text-2xl">أضف صورة الكائن</h2>
                        <span class="icon-box">
                            <i data-lucide="image-plus" class="size-6"></i>
                        </span>
                    </div>

                    <div id="identify-guest" class="identify-guest" hidden>
                        يمكنك استكشاف الميزة، لكن تحليل الصور يتطلب تسجيل الدخول.
                        <a href="{{ route('user.login') }}"
                            class="font-bold text-secondary underline">
                            تسجيل الدخول
                        </a>
                    </div>

                    <form id="identify-form">
                        <input id="image-input" type="file"
                            accept="image/jpeg,image/png,image/webp" hidden>

                        <input id="camera-input" type="file"
                            accept="image/*" capture="environment" hidden>

                        <div id="drop-zone" class="identify-drop-zone">
                            <span class="identify-upload-icon">
                                <i data-lucide="image-plus" class="size-10"></i>
                            </span>

                            <h3 class="mt-5 text-xl">اسحب الصورة وأفلتها هنا</h3>

                            <p class="mt-2 text-sm text-muted">
                                JPG, PNG, WEBP — حتى 5 MB بعد الضغط
                            </p>

                            <div class="mt-6 flex flex-wrap justify-center gap-3">
                                <button id="browse-image" type="button" class="btn-primary">
                                    <i data-lucide="upload" class="size-5"></i>
                                    اختيار صورة
                                </button>

                                <button id="capture-image" type="button" class="btn-secondary">
                                    <i data-lucide="camera" class="size-5"></i>
                                    التقاط صورة
                                </button>
                            </div>
                        </div>

                        <div id="preview-wrapper" class="identify-preview" hidden>
                            <img id="image-preview" alt="معاينة الصورة المختارة">

                            <button id="remove-image" type="button"
                                class="identify-remove-image" aria-label="إزالة الصورة">
                                <i data-lucide="x" class="size-5"></i>
                            </button>

                            <span id="image-size" class="identify-image-size"></span>
                        </div>

                        <div id="identify-error" class="identify-error mt-5"
                            role="alert" hidden>
                        </div>

                        <button id="analyze-button" type="submit"
                            class="btn-primary mt-6 w-full" disabled>
                            <i data-lucide="sparkles" class="size-5"></i>
                            <span>تحليل الصورة والتعرف على الكائن</span>
                        </button>
                    </form>

                    <div id="identify-loading" class="identify-loading"
                        role="status" aria-live="polite" hidden>

                        <span class="identify-spinner"></span>
                        <h3 class="mt-5 text-xl">جاري تحليل الصورة...</h3>

                        <p class="mt-2 text-sm text-muted">
                            يتم تحليل الكائن والتحقق من المعلومات المتاحة.
                            قد تستغرق العملية بعض الوقت.
                        </p>
                    </div>
                </div>

                <aside class="identify-guide">
                    <span class="section-eyebrow">للحصول على نتائج أفضل</span>
                    <h2 class="text-2xl">نصائح لاختيار الصورة</h2>

                    <div class="mt-6 space-y-5">
                        @foreach([
                            ['focus', 'صورة واضحة', 'اختر صورة تظهر تفاصيل الكائن قدر الإمكان.'],
                            ['sun', 'إضاءة مناسبة', 'تجنب الصور المظلمة أو المشوشة.'],
                            ['scan-line', 'كائن واحد', 'يفضل أن يكون الكائن ظاهرًا بشكل منفصل.'],
                            ['shield-check', 'مسافة آمنة', 'لا تقترب من الكائن للحصول على صورة أفضل.']
                        ] as [$icon, $title, $description])
                            <div class="flex items-start gap-4">
                                <span class="icon-box shrink-0">
                                    <i data-lucide="{{ $icon }}" class="size-5"></i>
                                </span>

                                <div>
                                    <h3 class="font-semibold">{{ $title }}</h3>
                                    <p class="mt-1 text-sm leading-loose text-muted">
                                        {{ $description }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="identify-privacy">
                        <i data-lucide="lock-keyhole" class="size-5 shrink-0"></i>

                        <p class="text-xs leading-loose">
                            تُرسل الصورة إلى خدمة الذكاء الاصطناعي لتحليلها.
                            تجنب رفع صور تحتوي على أشخاص أو معلومات شخصية.
                        </p>
                    </div>
                </aside>
            </div>

            <div id="identify-result" class="identify-result" hidden>

                <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="section-eyebrow">WildGuard AI</span>
                        <h2 id="result-heading" class="text-3xl">نتيجة التحليل</h2>
                    </div>

                    <button id="analyze-again" type="button" class="btn-secondary">
                        <i data-lucide="refresh-cw" class="size-4"></i>
                        تحليل صورة أخرى
                    </button>
                </div>

                <div class="result-overview">
                    <div class="result-image-wrapper">
                        <img id="result-image" alt="الصورة التي تم تحليلها">
                    </div>

                    <div class="result-identity">
                        <span id="result-status" class="result-status"></span>

                        <h2 id="result-name" class="mt-4 text-3xl md:text-4xl"></h2>

                        <p id="result-scientific-name"
                            class="mt-3 font-english text-lg italic text-muted" dir="ltr">
                        </p>

                        <div class="result-metadata">
                            <div>
                                <p class="text-xs text-muted">التصنيف</p>
                                <p id="result-category" class="mt-1 font-semibold"></p>
                            </div>

                            <div>
                                <p class="text-xs text-muted">المستوى التصنيفي</p>
                                <p id="result-rank" class="mt-1 font-semibold"></p>
                            </div>
                        </div>

                        <div class="result-verification">
                            <i data-lucide="database" class="size-5 shrink-0"></i>
                            <p id="result-verification-text"></p>
                        </div>

                        <p id="result-uncertainty"
                            class="mt-4 text-sm leading-loose text-muted" hidden>
                        </p>

                        <a id="local-article-link" class="btn-primary mt-6" hidden>
                            <i data-lucide="book-open" class="size-5"></i>
                            قراءة المقال العلمي
                        </a>
                    </div>
                </div>

                <div id="result-information" class="mt-8" hidden>
                    <p class="mb-5 text-sm text-muted">
                        المعلومات التالية مقترحة بواسطة الذكاء الاصطناعي،
                        وليست جميعها متحققة من مصادر مستقلة.
                    </p>

                    <div class="result-information-grid">
                        <article class="result-card" data-information-card>
                            <span class="icon-box">
                                <i data-lucide="book-open" class="size-5"></i>
                            </span>
                            <h3 class="mt-4 text-xl">نبذة عن الكائن</h3>
                            <p id="result-description" class="result-text"></p>
                        </article>

                        <article class="result-card" data-information-card>
                            <span class="icon-box">
                                <i data-lucide="scan-line" class="size-5"></i>
                            </span>
                            <h3 class="mt-4 text-xl">الخصائص الشكلية</h3>
                            <ul id="result-characteristics" class="result-list"></ul>
                        </article>

                        <article class="result-card" data-information-card>
                            <span class="icon-box">
                                <i data-lucide="trees" class="size-5"></i>
                            </span>
                            <h3 class="mt-4 text-xl">الموطن والانتشار</h3>
                            <p id="result-habitat" class="result-text"></p>
                        </article>

                        <article class="result-card" data-information-card>
                            <span class="icon-box">
                                <i data-lucide="activity" class="size-5"></i>
                            </span>
                            <h3 class="mt-4 text-xl">السلوك</h3>
                            <p id="result-behavior" class="result-text"></p>
                        </article>
                    </div>
                </div>

                <article id="result-research" class="result-card mt-6" hidden>
                    <div class="flex items-center gap-3">
                        <span class="icon-box">
                            <i data-lucide="globe" class="size-5"></i>
                        </span>
                        <h3 class="text-xl">البحث العلمي الخارجي</h3>
                    </div>

                    <p id="research-status" class="mt-4 text-sm text-muted"></p>
                    <div id="research-summary" class="result-text"></div>
                    <div id="research-entry-point" class="mt-5" hidden></div>
                </article>

                <article id="result-alternatives" class="result-card mt-6" hidden>
                    <h3 class="text-xl">احتمالات أخرى</h3>
                    <p class="mt-2 text-sm text-muted">
                        قد تتشابه بعض الأنواع في خصائصها الشكلية.
                    </p>

                    <div id="alternatives-list" class="mt-5 space-y-3"></div>
                </article>

                <article class="result-safety mt-6">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-alert" class="size-7 shrink-0"></i>
                        <h3 class="text-xl text-inherit">إرشادات السلامة</h3>
                    </div>

                    <ul class="result-list">
                        <li>لا تلمس الكائن أو تحاول الإمساك به.</li>
                        <li>لا تعتمد على نتيجة الصورة لتحديد أن الكائن آمن.</li>
                        <li>عند الاشتباه بلدغة أفعى، اطلب الرعاية الطبية الطارئة فورًا.</li>
                    </ul>

                    <p id="result-disclaimer" class="mt-4 text-sm leading-loose"></p>
                </article>

                <article id="result-sources" class="result-card mt-6" hidden>
                    <div class="flex items-center gap-3">
                        <span class="icon-box">
                            <i data-lucide="link" class="size-5"></i>
                        </span>
                        <h3 class="text-xl">المصادر والمراجع</h3>
                    </div>

                    <div id="sources-list" class="mt-5 space-y-3"></div>
                </article>
            </div>

            <div class="mt-20">
                <div class="section-header">
                    <span class="section-eyebrow">كيف تعمل التقنية؟</span>
                    <h2 class="section-title">ثلاث خطوات للاكتشاف</h2>
                </div>

                <div class="grid gap-5 md:grid-cols-3">
                    @foreach([
                        ['camera', '01', 'أضف صورة', 'اختر صورة موجودة لديك أو التقطها من مسافة آمنة.'],
                        ['scan-line', '02', 'حلّل الصورة', 'يحلل الذكاء الاصطناعي الخصائص المرئية للكائن.'],
                        ['book-open', '03', 'استكشف المعلومات', 'اطلع على الهوية المحتملة والمعلومات والمصادر المتاحة.']
                    ] as [$icon, $number, $title, $description])
                        <article class="identify-step">
                            <div class="flex items-center justify-between">
                                <span class="icon-box">
                                    <i data-lucide="{{ $icon }}" class="size-6"></i>
                                </span>
                                <span class="step-number">{{ $number }}</span>
                            </div>

                            <h3 class="mt-5 text-xl">{{ $title }}</h3>

                            <p class="mt-3 text-sm leading-loose text-muted">
                                {{ $description }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/user/identification.js')
@endpush
