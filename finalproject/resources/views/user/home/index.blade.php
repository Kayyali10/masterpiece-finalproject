@extends('user.layouts.app')

@section('title', 'الرئيسية')
@section('description', 'WildGuard منصة للتعرف على الحياة البرية والوقاية والسلامة في الأردن.')

@push('styles')
    @vite('resources/css/user/home.css')
@endpush

@section('content')

    <!-- Hero Section -->
    <section id="hero" class="hero-section">
        <img src="{{ asset('assets/user/images/hero/hero-poster.webp') }}" class="hero-media" alt="" fetchpriority="high"
            aria-hidden="true">

        <video id="hero-video" class="hero-media hero-video" data-src="{{ asset('assets/user/videos/hero.mp4') }}" muted
            loop playsinline preload="none" aria-hidden="true">
        </video>

        <div class="hero-overlay"></div>

        <div class="site-container hero-content">
            <span class="hero-eyebrow">
                <i data-lucide="leaf" class="size-4"></i>
                نحو تعايش آمن مع الطبيعة
            </span>

            <h1 class="hero-title">
                معرفة أكثر،
                <span>حياة أكثر أمانًا.</span>
            </h1>

            <p class="hero-description">
                اكتشف الحياة البرية في الأردن، وتعرّف على الكائنات المحيطة بك،
                واستفد من المعرفة والتكنولوجيا لحماية نفسك وعائلتك.
            </p>

            <div class="hero-actions">
                <a href="#ai" class="btn-accent">
                    <i data-lucide="scan-line" class="size-5"></i>
                    تعرّف على كائن
                </a>

                <a href="{{ route('user.encyclopedia.index') }}" class="btn hero-secondary">
                    <i data-lucide="book-open" class="size-5"></i>
                    استكشف الموسوعة
                </a>
            </div>
        </div>

        <button id="hero-video-toggle" type="button" class="hero-video-toggle" aria-label="تشغيل الفيديو" hidden>
            <i data-lucide="play" id="hero-play-icon" class="size-5"></i>
            <i data-lucide="pause" id="hero-pause-icon" class="size-5" hidden></i>
        </button>

        <a href="#services" class="hero-scroll">
            اكتشف المزيد
            <i data-lucide="chevron-down" class="size-5"></i>
        </a>
    </section>

    <!-- Quick Actions -->
    <section id="services" class="site-section bg-surface">
        <div class="site-container">
            <div class="section-header">
                <span class="section-eyebrow">خدماتنا</span>
                <h2 class="section-title">كيف يمكننا مساعدتك؟</h2>
                <p class="section-description">
                    أدوات ومعرفة تساعدك على فهم الحياة البرية والتعامل معها بأمان.
                </p>
            </div>

            @php
                $services = [
                    ['icon' => 'scan-line', 'title' => 'التعرف الذكي', 'description' => 'تعرّف على الكائنات باستخدام تقنيات الذكاء الاصطناعي.', 'href' => '#ai'],
                    ['icon' => 'map-pin', 'title' => 'الإبلاغ عن كائن', 'description' => 'ساهم في توثيق مشاهدات الكائنات البرية في منطقتك.', 'href' => url('/report-creature')],
                    ['icon' => 'heart-pulse', 'title' => 'الإبلاغ عن لدغة', 'description' => 'وثّق حوادث اللدغ بعد الحصول على الرعاية الطبية اللازمة.', 'href' => url('/report-bite')],
                    ['icon' => 'book-open', 'title' => 'الموسوعة العلمية', 'description' => 'اكتشف خصائص الكائنات ومواطنها ودرجات خطورتها.', 'href' => '#wildlife'],
                    ['icon' => 'shopping-bag', 'title' => 'متجر الحماية', 'description' => 'تصفّح منتجات الوقاية والسلامة الشخصية والمنزلية.', 'href' => route('user.store.index')],
                    ['icon' => 'shield-check', 'title' => 'دليل السلامة', 'description' => 'تعلّم طرق الوقاية والتصرف الآمن عند مواجهة الكائنات.', 'href' => '#safety'],
                ];
            @endphp

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($services as $service)
                    <a href="{{ $service['href'] }}" class="service-card">
                        <div class="flex items-start justify-between gap-4">
                            <span class="icon-box">
                                <i data-lucide="{{ $service['icon'] }}" class="size-6"></i>
                            </span>
                            <i data-lucide="arrow-up-left" class="service-arrow size-5"></i>
                        </div>

                        <h3 class="mt-6 text-xl">{{ $service['title'] }}</h3>
                        <p class="mt-3 text-sm leading-loose text-muted">
                            {{ $service['description'] }}
                        </p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Wildlife in Jordan -->
    <section id="wildlife" class="site-section">
        <div class="site-container">
            <div class="section-header">
                <span class="section-eyebrow">الحياة البرية في الأردن</span>
                <h2 class="section-title">عالم يستحق الاكتشاف</h2>
                <p class="section-description">
                    تعرّف على تنوع الكائنات البرية واكتشف دورها في التوازن البيئي.
                </p>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($categories as $category)
                    <a href="{{ route('user.encyclopedia.index', ['category_id' => $category->id]) }}" class="wildlife-card">
                        @if($category->cover_image)
                            <img src="{{ asset('storage/' . $category->cover_image) }}" alt="{{ $category->name }}" loading="lazy"
                                decoding="async">
                        @else
                            <div class="wildlife-placeholder">
                                <i data-lucide="leaf" class="size-16"></i>
                            </div>
                        @endif

                        <div class="wildlife-overlay"></div>

                        <div class="wildlife-content">
                            <span class="wildlife-count">
                                {{ $category->species_count }} نوع مسجل
                            </span>

                            <h3 class="mt-3 text-3xl text-white">
                                {{ $category->name }}
                            </h3>

                            <div class="mt-4 flex items-center justify-between">
                                <span class="text-sm text-white/85">اكتشف الأنواع</span>
                                <i data-lucide="arrow-left" class="size-5 text-white"></i>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="col-span-full text-center text-muted">
                        نعمل على إضافة المزيد من الكائنات إلى الموسوعة.
                    </p>
                @endforelse
            </div>

            <div class="mt-10 text-center">
                <a href="{{ route('user.encyclopedia.index') }}" class="btn-secondary">
                    استكشف الموسوعة كاملة
                    <i data-lucide="arrow-left" class="size-4"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- WildGuard AI -->
    <section id="ai" class="site-section ai-section">
        <div class="site-container">
            <div class="grid items-center gap-14 lg:grid-cols-2">
                <div>
                    <span class="ai-eyebrow">
                        <i data-lucide="sparkles" class="size-4"></i>
                        WildGuard AI
                    </span>

                    <h2 class="mt-6 text-3xl leading-relaxed text-white md:text-5xl">
                        صورة واحدة،
                        <span class="block text-[#19D39A]">معرفة أوسع.</span>
                    </h2>

                    <p class="mt-6 leading-loose text-[#C4DED3]">
                        هل شاهدت كائنًا ولم تتمكن من التعرف عليه؟
                        تساعدك تقنية التعرف الذكي على استكشاف الأنواع المحتملة
                        والوصول إلى المعلومات المتعلقة بها.
                    </p>

                    <div class="ai-steps">
                        @foreach([
                                ['camera', 'التقط أو ارفع صورة من مسافة آمنة'],
                                ['scan-line', 'حلّل الصورة باستخدام الذكاء الاصطناعي'],
                                ['book-open', 'استكشف النتائج والمعلومات المتاحة']
                            ] as [$icon, $text])
                            <div class="flex items-center gap-4">
                                <span class="ai-step-icon">
                                    <i data-lucide="{{ $icon }}" class="size-5"></i>
                                </span>
                                <span class="text-sm text-white">{{ $text }}</span>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('user.identification.index') }}" class="btn-accent mt-8">
                        جرّب التعرف الذكي
                        <i data-lucide="arrow-left" class="size-4"></i>
                    </a>

                    <p class="mt-5 text-xs leading-loose text-[#B0CFC1]">
                        نتائج الذكاء الاصطناعي تقديرية، ولا يمكن الاعتماد عليها
                        لتأكيد أن الكائن آمن أو غير سام.
                    </p>
                </div>

                <div class="ai-visual">
                    <img src="{{ asset('assets/user/images/hero/hero-poster.webp') }}" alt="" loading="lazy"
                        decoding="async">

                    <div class="ai-scan-frame">
                        <i data-lucide="scan-line" class="size-16 text-[#19D39A]"></i>
                    </div>

                    <div class="ai-visual-caption">
                        <i data-lucide="scan-line" class="size-6 text-[#19D39A]"></i>
                        <div>
                            <p class="font-bold text-white">استكشف الكائنات بالذكاء الاصطناعي</p>
                            <p class="text-xs text-white/70">Species Identification</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Discover the Wild -->
    <section id="discover" class="site-section">
        <div class="site-container">
            <div class="section-header">
                <span class="section-eyebrow">اكتشف وتعلّم</span>
                <h2 class="section-title">أسرار الحياة البرية</h2>
                <p class="section-description">
                    حقائق مدهشة ومعلومات تساعدك على تصحيح المفاهيم الشائعة.
                </p>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <article class="fact-card">
                    <span class="icon-box">
                        <i data-lucide="lightbulb" class="size-6"></i>
                    </span>

                    <span class="mt-6 block text-sm font-bold text-secondary">هل تعلم؟</span>
                    <h3 class="mt-3 text-2xl">
                        العقارب تتوهج تحت الأشعة فوق البنفسجية!
                    </h3>

                    <p class="mt-4 leading-loose text-muted">
                        تحتوي الطبقة الخارجية للعقارب على مواد تجعلها تتوهج
                        عند تعرضها للأشعة فوق البنفسجية.
                    </p>

                    <a href="https://australian.museum/learn/animals/spiders/scorpions/" target="_blank"
                        rel="noopener noreferrer"
                        class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-secondary">
                        المصدر: المتحف الأسترالي
                        <i data-lucide="arrow-up-left" class="size-4"></i>
                    </a>
                </article>

                <article class="fact-card myth-card">
                    <span class="icon-box">
                        <i data-lucide="circle-help" class="size-6"></i>
                    </span>

                    <span class="mt-6 block text-sm font-bold text-secondary">
                        حقيقة أم خرافة؟
                    </span>

                    <h3 class="mt-3 text-2xl">
                        يجب مص السم من مكان لدغة الأفعى.
                    </h3>

                    <details class="myth-answer mt-6">
                        <summary class="btn-secondary">
                            اكتشف الحقيقة
                            <i data-lucide="chevron-down" class="size-4"></i>
                        </summary>

                        <div class="mt-4 leading-loose text-muted">
                            <strong class="text-danger">خرافة.</strong>
                            لا تحاول مص السم أو شق مكان اللدغة.
                            اطلب الرعاية الطبية الطارئة دون تأخير.
                            <a href="https://www.cdc.gov/niosh/outdoor-workers/about/venomous-snakes.html" target="_blank"
                                rel="noopener noreferrer" class="mt-3 block text-sm font-semibold text-secondary">
                                المصدر: CDC
                            </a>
                        </div>
                    </details>
                </article>
            </div>
        </div>
    </section>

    <!-- Safety Guide -->
    <section id="safety" class="site-section bg-accent-soft">
        <div class="site-container">
            <div class="section-header">
                <span class="section-eyebrow">دليل الوقاية والسلامة</span>
                <h2 class="section-title">سلامتك تبدأ بالمعرفة</h2>
                <p class="section-description">
                    خطوات بسيطة تساعدك على تقليل مخاطر مواجهة الكائنات البرية.
                </p>
            </div>

            <div class="grid gap-5 md:grid-cols-3">
                @foreach([
                        ['house', 'في المنزل', 'أغلق الفتحات والشقوق، وحافظ على نظافة الأماكن المحيطة بالمنزل.'],
                        ['trees', 'في الطبيعة', 'ارتدِ أحذية مناسبة، وانتبه للأماكن التي تضع فيها يديك وقدميك.'],
                        ['shield-alert', 'عند مواجهة كائن', 'حافظ على مسافة آمنة، ولا تحاول لمس الكائن أو الإمساك به.']
                    ] as [$icon, $title, $description])
                    <article class="safety-card">
                        <span class="icon-box">
                            <i data-lucide="{{ $icon }}" class="size-6"></i>
                        </span>

                        <h3 class="mt-5 text-xl">{{ $title }}</h3>
                        <p class="mt-3 text-sm leading-loose text-muted">
                            {{ $description }}
                        </p>
                    </article>
                @endforeach
            </div>

            <div class="safety-notice">
                <i data-lucide="heart-pulse" class="size-7 shrink-0"></i>
                <div>
                    <h3 class="font-bold text-inherit">في حال التعرض للدغة أفعى</h3>
                    <p class="mt-1 text-sm leading-loose">
                        اطلب الرعاية الطبية الطارئة فورًا.
                        لا تنتظر نتيجة التعرف الذكي أو الرد على البلاغ.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section id="products" class="site-section bg-surface">
        <div class="site-container">
            <div class="section-header">
                <span class="section-eyebrow">متجر WildGuard</span>
                <h2 class="section-title">حماية أفضل لك ولعائلتك</h2>
                <p class="section-description">
                    اكتشف مجموعة مختارة من منتجات الوقاية والسلامة.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 min-[420px]:grid-cols-2 lg:grid-cols-4">
                @forelse($products as $product)
                    <article class="home-product-card">
                        <a href="{{ route('user.store.show', $product->slug) }}" class="product-image-wrapper">

                            @if($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy"
                                    decoding="async">
                            @else
                                <i data-lucide="package" class="size-16 text-muted"></i>
                            @endif

                            @if($product->sale_price !== null)
                                <span class="product-sale">عرض خاص</span>
                            @endif
                        </a>

                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-xs text-secondary">
                                {{ $product->category?->name }}
                            </p>

                            <h3 class="mt-2 text-base">
                                {{ $product->name }}
                            </h3>

                            <div class="mt-auto pt-4">
                                <div class="mb-4 flex flex-wrap items-center gap-2">
                                    <strong class="text-lg text-primary">
                                        {{ number_format((float) ($product->sale_price ?? $product->price), 2) }} د.أ
                                    </strong>

                                    @if($product->sale_price !== null)
                                        <del class="text-xs text-muted">
                                            {{ number_format((float) $product->price, 2) }} د.أ
                                        </del>
                                    @endif
                                </div>

                                <a href="{{ route('user.store.show', $product->slug) }}" class="btn-secondary w-full">
                                    تفاصيل المنتج
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="col-span-full py-8 text-center text-muted">
                        ستتوفر المنتجات المميزة قريبًا.
                    </p>
                @endforelse
            </div>

            <div class="mt-10 text-center">
                <a href="{{ url('/store') }}" class="btn-primary">
                    تصفّح المتجر
                    <i data-lucide="arrow-left" class="size-4"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- About WildGuard -->
    <section id="about" class="site-section">
        <div class="site-container">
            <div class="grid items-center gap-12 lg:grid-cols-2">
                <div class="about-visual">
                    <img src="{{ asset('assets/user/images/hero/hero-poster.webp') }}" alt="" loading="lazy"
                        decoding="async">

                    <div class="about-visual-label">
                        <i data-lucide="leaf" class="size-8"></i>
                        <span class="font-english text-2xl font-bold">WildGuard</span>
                    </div>
                </div>

                <div>
                    <span class="section-eyebrow">من نحن</span>
                    <h2 class="section-title">حماية الإنسان والطبيعة معًا</h2>

                    <p class="mt-6 leading-loose text-muted">
                        WildGuard منصة رقمية تهدف إلى تعزيز الوعي بالحياة البرية
                        في الأردن، ونشر المعرفة العلمية حول الكائنات وطرق الوقاية
                        من مخاطرها، باستخدام التكنولوجيا الحديثة.
                    </p>

                    <div class="mt-8 space-y-5">
                        @foreach([
                                ['book-open', 'المعرفة والتوعية'],
                                ['shield-check', 'الوقاية والسلامة'],
                                ['sparkles', 'التكنولوجيا والابتكار'],
                                ['leaf', 'احترام الحياة البرية']
                            ] as [$icon, $title])
                            <div class="flex items-center gap-4">
                                <span class="icon-box size-10">
                                    <i data-lucide="{{ $icon }}" class="size-5"></i>
                                </span>
                                <span class="font-semibold">{{ $title }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Support WildGuard -->
    <section id="support" class="support-section">
        <div class="site-container">
            <div class="support-content">
                <span class="support-icon">
                    <i data-lucide="hand-heart" class="size-10"></i>
                </span>

                <h2 class="mt-6 text-3xl text-white md:text-5xl">
                    كن جزءًا من التغيير
                </h2>

                <p class="mx-auto mt-5 max-w-2xl leading-loose text-[#DFF9F0]">
                    ساهم في نشر ثقافة الوقاية والسلامة وتعزيز الوعي بأهمية
                    الحياة البرية. معًا نبني مجتمعًا أكثر معرفة ومسؤولية.
                </p>

                <a href="#contact" class="btn-accent mt-8">
                    تواصل معنا لدعم المبادرة
                    <i data-lucide="arrow-left" class="size-4"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="site-section">
        <div class="site-container">
            <div class="section-header">
                <span class="section-eyebrow">هل لديك استفسار؟</span>
                <h2 class="section-title">الأسئلة الشائعة</h2>
            </div>

            @php
                $faqs = [
                    [
                        'هل أحتاج إلى حساب لاستخدام WildGuard؟',
                        'يمكنك تصفح الموسوعة والمتجر دون تسجيل الدخول، بينما تتطلب خدمات البلاغات والطلبات حسابًا.'
                    ],

                    [
                        'هل التعرف بالذكاء الاصطناعي دقيق دائمًا؟',
                        'لا، النتائج تقديرية وقد تكون خاطئة. لا تعتمد عليها لتأكيد أن الكائن غير خطر.'
                    ],

                    [
                        'كيف يمكنني الإبلاغ عن كائن؟',
                        'من خلال تسجيل الدخول وفتح صفحة الإبلاغ وإضافة الموقع والتفاصيل والصورة إن أمكن بأمان.'
                    ],

                    [
                        'ما طرق الدفع المتاحة في المتجر؟',
                        'الدفع عند الاستلام هو طريقة الدفع المعتمدة حاليًا.'
                    ],

                    [
                        'هل WildGuard بديل عن خدمات الطوارئ؟',
                        'لا، المنصة مخصصة للمعرفة والتوعية والبلاغات، وليست خدمة طوارئ أو بديلًا عن الرعاية الطبية.'
                    ],
                ];
            @endphp

            <div class="faq-list">
                @foreach($faqs as [$question, $answer])
                    <details name="home-faq" class="faq-item">
                        <summary>
                            <span>{{ $question }}</span>
                            <i data-lucide="plus" class="faq-icon size-5 shrink-0"></i>
                        </summary>

                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Contact Us -->
    <section id="contact" class="site-section bg-surface">
        <div class="site-container">
            <div class="grid items-start gap-12 lg:grid-cols-2">
                <div>
                    <span class="section-eyebrow">تواصل معنا</span>
                    <h2 class="section-title">خلينا على تواصل</h2>

                    <p class="mt-6 max-w-lg leading-loose text-muted">
                        لديك استفسار أو اقتراح؟ يسعدنا سماع أفكارك
                        وملاحظاتك لمساعدتنا على تطوير منصة WildGuard.
                    </p>

                    <div class="mt-8 space-y-5">
                        <div class="contact-info">
                            <span class="icon-box">
                                <i data-lucide="mail" class="size-5"></i>
                            </span>

                            <div>
                                <h3 class="font-semibold">الرسائل والاستفسارات</h3>
                                <p class="mt-1 text-sm text-muted">
                                    أرسل رسالتك باستخدام النموذج.
                                </p>
                            </div>
                        </div>

                        <div class="contact-info">
                            <span class="icon-box">
                                <i data-lucide="map-pin" class="size-5"></i>
                            </span>

                            <div>
                                <h3 class="font-semibold">الأردن</h3>
                                <p class="mt-1 text-sm text-muted">
                                    معرفة محلية ووعي مجتمعي.
                                </p>
                            </div>
                        </div>
                    </div>

                    <p class="mt-8 text-sm leading-loose text-danger">
                        نموذج التواصل ليس مخصصًا لحالات الطوارئ.
                    </p>
                </div>

                <div class="contact-form-card">
                    <h3 class="mb-6 text-2xl">أرسل لنا رسالة</h3>

                    <div id="contact-guest" class="mb-5 rounded-card bg-accent-soft p-4 text-sm" hidden>
                        يرجى تسجيل الدخول لتتمكن من إرسال رسالتك.
                        <a href="{{ route('user.login') }}" class="font-bold text-secondary underline">
                            تسجيل الدخول
                        </a>
                    </div>

                    <div id="contact-result" role="status" class="mb-5 rounded-button p-3 text-sm" hidden>
                    </div>

                    <form id="contact-form" class="space-y-5">
                        <div>
                            <label for="contact-name" class="form-label">الاسم الكامل</label>
                            <input id="contact-name" class="form-input" type="text" autocomplete="name" readonly>
                        </div>

                        <div>
                            <label for="contact-email" class="form-label">البريد الإلكتروني</label>
                            <input id="contact-email" class="form-input" type="email" dir="ltr" autocomplete="email"
                                readonly>
                        </div>

                        <div>
                            <label for="contact-message" class="form-label">رسالتك</label>
                            <textarea id="contact-message" name="message" class="form-input min-h-36 resize-y"
                                maxlength="10000" placeholder="اكتب رسالتك هنا..." required></textarea>
                        </div>

                        <button id="contact-submit" type="submit" class="btn-primary w-full">
                            <i data-lucide="send" class="size-4"></i>
                            <span>إرسال الرسالة</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/user/home.js')
@endpush