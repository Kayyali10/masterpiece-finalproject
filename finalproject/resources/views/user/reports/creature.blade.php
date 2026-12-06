
@extends('user.layouts.app')

@section('title', 'الإبلاغ عن مشاهدة كائن')

@section('description', 'قدم بلاغًا عن مشاهدة كائن بري وساهم في توثيق الحياة البرية في الأردن.')

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')

    <section class="report-form-hero">
        <div class="site-container">

            <a href="{{ route('user.reports.index') }}"
                class="report-back-link">

                <i data-lucide="arrow-right" class="size-4"></i>
                العودة إلى البلاغات

            </a>

            <div class="mt-8 text-center">

                <span class="reports-hero-icon">
                    <i data-lucide="binoculars" class="size-10"></i>
                </span>

                <p class="mt-5 font-english font-semibold text-[#19D39A]">
                    Wildlife Observation Report
                </p>

                <h1 class="mt-4 text-3xl font-extrabold text-white md:text-5xl">
                    الإبلاغ عن مشاهدة كائن بري
                </h1>

                <p class="mx-auto mt-4 max-w-2xl leading-loose text-[#DFF9F0]">
                    شاركنا تفاصيل المشاهدة وساهم في فهم انتشار
                    الكائنات البرية وتعزيز سلامة المجتمع.
                </p>

            </div>
        </div>
    </section>

    <section class="site-section">

        <div id="creature-report"
            class="site-container"
            data-login-url="{{ route('user.login') }}"
            data-history-url="{{ route('user.reports.history') }}"
            data-details-url="{{ route('user.reports.show', ['type' => 'creature', 'id' => 0]) }}">

            {{-- Guest Notice --}}

            <div id="report-guest" class="report-guest-notice" hidden>

                <span class="icon-box">
                    <i data-lucide="lock-keyhole" class="size-6"></i>
                </span>

                <h2 class="mt-4 text-xl font-bold">
                    سجل دخولك لتقديم البلاغ
                </h2>

                <p class="mt-3 text-sm leading-loose text-muted">
                    يمكنك تقديم البلاغات ومتابعة حالتها من خلال حسابك.
                </p>

                <a href="{{ route('user.login') }}"
                    class="btn-primary mt-5">

                    تسجيل الدخول

                </a>

            </div>

            <div id="report-workspace" class="report-workspace" hidden>

                <div class="report-main">

                    {{-- Stepper --}}

                    <nav class="report-stepper" aria-label="مراحل تقديم البلاغ">

                        @foreach([
                            ['bug', 'الكائن'],
                            ['camera', 'الصورة'],
                            ['map-pin', 'الموقع'],
                            ['clipboard-check', 'المراجعة']
                        ] as $index => [$icon, $label])

                            <div
                                class="report-step {{ $index === 0 ? 'is-active' : '' }}"
                                data-step-indicator="{{ $index }}"
                                @if($index === 0) aria-current="step" @endif>

                                <span class="report-step-icon">
                                    <i data-lucide="{{ $icon }}" class="size-5"></i>
                                </span>

                                <span class="report-step-label">
                                    {{ $label }}
                                </span>

                            </div>

                        @endforeach

                    </nav>

                    <form id="creature-report-form" novalidate>

                        {{-- Step 1: Creature Information --}}

                        <div class="report-form-card" data-report-step="0">

                            <span class="section-eyebrow">
                                الخطوة الأولى
                            </span>

                            <h2 class="mt-3 text-2xl font-bold">
                                معلومات الكائن
                            </h2>

                            <p class="mt-2 text-sm leading-loose text-muted">
                                اختر نوع الكائن الذي شاهدته، أو أدخل اسمه إن كنت تعرفه.
                            </p>

                            <div class="report-creature-options">

                                @foreach([
                                    ['أفعى', 'أفعى', 'waves'],
                                    ['عقرب', 'عقرب', 'bug'],
                                    ['عنكبوت', 'عنكبوت', 'bug'],
                                    ['غير معروف', 'كائن آخر / غير معروف', 'circle-help']
                                ] as [$value, $label, $icon])

                                    <button
                                        type="button"
                                        class="report-creature-option"
                                        data-creature-type="{{ $value }}"
                                        aria-pressed="false">

                                        <span class="report-option-icon">
                                            <i data-lucide="{{ $icon }}" class="size-7"></i>
                                        </span>

                                        <span>{{ $label }}</span>

                                    </button>

                                @endforeach

                            </div>

                            <div class="mt-6">

                                <label for="creature-type" class="form-label">
                                    نوع الكائن
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    id="creature-type"
                                    name="creature_type"
                                    type="text"
                                    class="form-input"
                                    maxlength="150"
                                    placeholder="مثال: أفعى فلسطين، عقرب أصفر، غير معروف"
                                    required>

                                <p class="report-field-hint">
                                    يمكنك الإبلاغ عن كائن غير موجود في الموسوعة.
                                </p>

                                <p class="report-field-error"
                                    data-error-for="creature_type" hidden></p>

                            </div>

                            <div class="mt-6">

                                <label for="creature-quantity" class="form-label">
                                    عدد الكائنات
                                    <span class="report-optional">اختياري</span>
                                </label>

                                <input
                                    id="creature-quantity"
                                    name="quantity"
                                    type="number"
                                    min="1"
                                    max="10000"
                                    step="1"
                                    class="form-input"
                                    placeholder="مثال: 1">

                                <p class="report-field-error"
                                    data-error-for="quantity" hidden></p>

                            </div>

                        </div>

                        {{-- Step 2: Image --}}

                        <div class="report-form-card" data-report-step="1" hidden>

                            <span class="section-eyebrow">
                                الخطوة الثانية
                            </span>

                            <h2 class="mt-3 text-2xl font-bold">
                                صورة المشاهدة
                            </h2>

                            <p class="mt-2 text-sm leading-loose text-muted">
                                إضافة صورة اختيارية، لكنها قد تساعد الإدارة
                                على مراجعة البلاغ.
                            </p>

                            <input
                                id="report-image-input"
                                name="image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                hidden>

                            <input
                                id="report-camera-input"
                                type="file"
                                accept="image/*"
                                capture="environment"
                                hidden>

                            <div id="report-drop-zone" class="report-drop-zone">

                                <span class="report-upload-icon">
                                    <i data-lucide="image-plus" class="size-10"></i>
                                </span>

                                <h3 class="mt-5 text-xl font-bold">
                                    اسحب الصورة وأفلتها هنا
                                </h3>

                                <p class="mt-2 text-sm text-muted">
                                    JPG, PNG, WEBP — حتى 5 MB بعد الضغط
                                </p>

                                <div class="mt-6 flex flex-wrap justify-center gap-3">

                                    <button
                                        id="report-browse-image"
                                        type="button"
                                        class="btn-primary">

                                        <i data-lucide="upload" class="size-5"></i>
                                        اختيار صورة

                                    </button>

                                    <button
                                        id="report-capture-image"
                                        type="button"
                                        class="btn-secondary">

                                        <i data-lucide="camera" class="size-5"></i>
                                        التقاط صورة

                                    </button>

                                </div>

                            </div>

                            <div id="report-image-preview"
                                class="report-image-preview" hidden>

                                <img id="report-preview-img"
                                    alt="معاينة صورة المشاهدة">

                                <button
                                    id="report-remove-image"
                                    type="button"
                                    class="report-remove-image"
                                    aria-label="إزالة الصورة">

                                    <i data-lucide="x" class="size-5"></i>

                                </button>

                                <span id="report-image-size"
                                    class="report-image-size"></span>

                            </div>

                            <p class="report-field-error"
                                data-error-for="image" hidden></p>

                            {{-- AI Identification --}}

                            <div class="report-ai-card">

                                <span class="icon-box shrink-0">
                                    <i data-lucide="sparkles" class="size-6"></i>
                                </span>

                                <div class="min-w-0 flex-1">

                                    <h3 class="font-bold">
                                        لا تعرف نوع الكائن؟
                                    </h3>

                                    <p class="mt-2 text-sm leading-loose text-muted">
                                        استخدم التعرف الذكي للحصول على اقتراح
                                        لهوية الكائن الموجود في الصورة.
                                    </p>

                                    <button
                                        id="report-ai-button"
                                        type="button"
                                        class="btn-secondary mt-4"
                                        disabled>

                                        <i data-lucide="scan-line" class="size-5"></i>
                                        تحليل الصورة

                                    </button>

                                </div>

                            </div>

                            <div id="report-ai-loading"
                                class="report-ai-loading"
                                role="status"
                                aria-live="polite"
                                hidden>

                                <span class="report-spinner"></span>

                                <p>جاري تحليل الصورة...</p>

                            </div>

                            <div id="report-ai-result"
                                class="report-ai-result" hidden>

                                <p class="text-xs font-semibold text-muted">
                                    الهوية المحتملة للكائن
                                </p>

                                <h3 id="report-ai-name"
                                    class="mt-2 text-xl font-bold"></h3>

                                <p id="report-ai-scientific-name"
                                    class="mt-2 font-english italic text-muted"
                                    dir="ltr"></p>

                                <p id="report-ai-disclaimer"
                                    class="mt-3 text-sm leading-loose text-muted"></p>

                                <button
                                    id="report-use-ai-result"
                                    type="button"
                                    class="btn-primary mt-4"
                                    hidden>

                                    <i data-lucide="check" class="size-5"></i>
                                    استخدام الاسم المقترح

                                </button>

                            </div>

                            <p id="report-ai-error"
                                class="report-field-error"
                                role="alert"
                                hidden></p>

                        </div>

                        {{-- Step 3: Location --}}

                        <div class="report-form-card" data-report-step="2" hidden>

                            <span class="section-eyebrow">
                                الخطوة الثالثة
                            </span>

                            <h2 class="mt-3 text-2xl font-bold">
                                موقع المشاهدة
                            </h2>

                            <p class="mt-2 text-sm leading-loose text-muted">
                                أدخل موقع مشاهدة الكائن، وليس بالضرورة موقعك الحالي.
                            </p>

                            <div class="report-location-grid">

                                <div>

                                    <label for="report-governorate" class="form-label">
                                        المحافظة
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        id="report-governorate"
                                        name="governorate"
                                        class="form-input"
                                        required>

                                        <option value="">اختر المحافظة</option>

                                        @foreach([
                                            'عمان',
                                            'إربد',
                                            'الزرقاء',
                                            'البلقاء',
                                            'المفرق',
                                            'جرش',
                                            'عجلون',
                                            'مادبا',
                                            'الكرك',
                                            'الطفيلة',
                                            'معان',
                                            'العقبة'
                                        ] as $governorate)

                                            <option value="{{ $governorate }}">
                                                {{ $governorate }}
                                            </option>

                                        @endforeach

                                    </select>

                                    <p class="report-field-error"
                                        data-error-for="governorate" hidden></p>

                                </div>

                                <div>

                                    <label for="report-area" class="form-label">
                                        المنطقة
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        id="report-area"
                                        name="area"
                                        type="text"
                                        class="form-input"
                                        maxlength="150"
                                        placeholder="اسم المنطقة"
                                        required>

                                    <p class="report-field-error"
                                        data-error-for="area" hidden></p>

                                </div>

                            </div>

                            <div class="mt-5">

                                <label for="report-landmark" class="form-label">
                                    أقرب معلم
                                    <span class="report-optional">اختياري</span>
                                </label>

                                <input
                                    id="report-landmark"
                                    name="landmark"
                                    type="text"
                                    class="form-input"
                                    maxlength="255"
                                    placeholder="مثال: بالقرب من أرض زراعية">

                                <p class="report-field-error"
                                    data-error-for="landmark" hidden></p>

                            </div>

                            {{-- Shared Map --}}

                            <div class="report-map-section">

                                <h3 class="text-lg font-bold">
                                    تحديد الموقع على الخريطة
                                    <span class="report-optional">اختياري</span>
                                </h3>

                                <p class="mt-2 text-sm leading-loose text-muted">
                                    اضغط على الخريطة لتحديد موقع المشاهدة،
                                    أو استخدم موقعك الحالي إذا كنت في نفس المكان.
                                </p>

                                <div id="report-map" class="report-map"></div>

                                <div class="mt-4 flex flex-wrap gap-3">

                                    <button
                                        id="report-locate"
                                        type="button"
                                        class="btn-primary">

                                        <i data-lucide="locate-fixed" class="size-5"></i>
                                        استخدم موقعي الحالي

                                    </button>

                                    <button
                                        id="report-clear-location"
                                        type="button"
                                        class="btn-secondary"
                                        disabled>

                                        <i data-lucide="trash-2" class="size-5"></i>
                                        إزالة الموقع

                                    </button>

                                </div>

                                <div class="report-coordinate-grid">

                                    <div class="report-coordinate">

                                        <span>Latitude</span>

                                        <strong id="report-latitude-display" dir="ltr">
                                            —
                                        </strong>

                                    </div>

                                    <div class="report-coordinate">

                                        <span>Longitude</span>

                                        <strong id="report-longitude-display" dir="ltr">
                                            —
                                        </strong>

                                    </div>

                                </div>

                                <input id="report-latitude"
                                    name="latitude" type="hidden">

                                <input id="report-longitude"
                                    name="longitude" type="hidden">

                                <p id="report-map-error"
                                    class="report-field-error"
                                    role="alert"
                                    hidden></p>

                                <p class="report-field-error"
                                    data-error-for="latitude" hidden></p>

                                <p class="report-field-error"
                                    data-error-for="longitude" hidden></p>

                                <p class="report-field-hint flex items-start gap-2">

                                    <i data-lucide="lock-keyhole"
                                        class="size-4 shrink-0"></i>

                                    مشاركة الإحداثيات اختيارية.
                                    تستخدم الخريطة خدمة OpenStreetMap الخارجية.

                                </p>

                            </div>

                        </div>

                        {{-- Step 4: Details & Review --}}

                        <div class="report-form-card" data-report-step="3" hidden>

                            <span class="section-eyebrow">
                                الخطوة الرابعة
                            </span>

                            <h2 class="mt-3 text-2xl font-bold">
                                التفاصيل ومراجعة البلاغ
                            </h2>

                            <div class="mt-6">

                                <label for="report-observed-at" class="form-label">
                                    تاريخ ووقت المشاهدة
                                    <span class="report-optional">اختياري</span>
                                </label>

                                <input
                                    id="report-observed-at"
                                    name="observed_at"
                                    type="datetime-local"
                                    class="form-input">

                                <p class="report-field-error"
                                    data-error-for="observed_at" hidden></p>

                            </div>

                            <div class="mt-6">

                                <label for="report-description" class="form-label">
                                    وصف المشاهدة
                                    <span class="text-danger">*</span>
                                </label>

                                <textarea
                                    id="report-description"
                                    name="description"
                                    rows="5"
                                    maxlength="10000"
                                    class="form-input resize-y"
                                    placeholder="صف الكائن ومكان وجوده والظروف المحيطة بالمشاهدة..."
                                    required></textarea>

                                <div class="mt-2 flex justify-between gap-3">

                                    <p class="text-xs text-muted">
                                        تجنب إدخال معلومات شخصية غير ضرورية.
                                    </p>

                                    <span id="report-description-count"
                                        class="text-xs text-muted">

                                        0 / 10000

                                    </span>

                                </div>

                                <p class="report-field-error"
                                    data-error-for="description" hidden></p>

                            </div>

                            {{-- Report Summary --}}

                            <div class="report-review">

                                <h3 class="flex items-center gap-3 text-lg font-bold">

                                    <i data-lucide="clipboard-check"
                                        class="size-6 text-secondary"></i>

                                    ملخص البلاغ

                                </h3>

                                <dl class="report-review-grid">

                                    @foreach([
                                        'creature_type' => 'نوع الكائن',
                                        'quantity' => 'العدد',
                                        'governorate' => 'المحافظة',
                                        'area' => 'المنطقة',
                                        'landmark' => 'أقرب معلم',
                                        'location' => 'الموقع الجغرافي',
                                        'image' => 'الصورة المرفقة',
                                        'observed_at' => 'وقت المشاهدة',
                                        'description' => 'الوصف'
                                    ] as $field => $label)

                                        <div class="report-review-item">

                                            <dt>{{ $label }}</dt>

                                            <dd data-review="{{ $field }}">
                                                —
                                            </dd>

                                        </div>

                                    @endforeach

                                </dl>

                            </div>

                            <label class="report-confirmation">

                                <input
                                    id="report-confirmation"
                                    type="checkbox"
                                    required>

                                <span>
                                    أؤكد أن المعلومات المدخلة صحيحة حسب معرفتي،
                                    وأفهم أن تقديم البلاغ لا يمثل طلب استجابة طارئة.
                                </span>

                            </label>

                        </div>

                        {{-- Global Error --}}

                        <div id="report-error"
                            class="report-error"
                            role="alert"
                            hidden></div>

                        {{-- Navigation --}}

                        <div class="report-form-navigation">

                            <button
                                id="report-prev"
                                type="button"
                                class="btn-secondary"
                                disabled>

                                <i data-lucide="arrow-right" class="size-5"></i>
                                السابق

                            </button>

                            <span id="report-step-counter" class="text-sm text-muted">
                                1 / 4
                            </span>

                            <button
                                id="report-next"
                                type="button"
                                class="btn-primary">

                                التالي
                                <i data-lucide="arrow-left" class="size-5"></i>

                            </button>

                            <button
                                id="report-submit"
                                type="submit"
                                class="btn-primary"
                                hidden>

                                <i data-lucide="send" class="size-5"></i>

                                <span>إرسال البلاغ</span>

                            </button>

                        </div>

                    </form>

                </div>

                {{-- Sidebar --}}

                <aside class="report-sidebar">

                    <div class="report-guide-card">

                        <span class="icon-box">
                            <i data-lucide="shield-check" class="size-6"></i>
                        </span>

                        <h2 class="mt-5 text-xl font-bold">
                            قبل تقديم البلاغ
                        </h2>

                        <div class="mt-6 space-y-5">

                            @foreach([
                                [
                                    'shield-check',
                                    'حافظ على سلامتك',
                                    'لا تقترب من الكائن أو تحاول الإمساك به.'
                                ],
                                [
                                    'camera',
                                    'التقط صورة آمنة',
                                    'استخدم صورة موجودة لديك أو التقطها من مسافة آمنة.'
                                ],
                                [
                                    'map-pin',
                                    'حدد موقع المشاهدة',
                                    'أدخل المعلومات الجغرافية بدقة قدر الإمكان.'
                                ],
                                [
                                    'clipboard-check',
                                    'راجع المعلومات',
                                    'تأكد من التفاصيل قبل إرسال البلاغ.'
                                ]
                            ] as [$icon, $title, $description])

                                <div class="flex items-start gap-3">

                                    <span class="report-guide-icon">
                                        <i data-lucide="{{ $icon }}"
                                            class="size-5"></i>
                                    </span>

                                    <div>

                                        <h3 class="text-sm font-bold">
                                            {{ $title }}
                                        </h3>

                                        <p class="mt-1 text-xs leading-loose text-muted">
                                            {{ $description }}
                                        </p>

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    </div>

                    <div class="reports-safety-notice">

                        <i data-lucide="shield-alert"
                            class="size-6 shrink-0"></i>

                        <div>

                            <h3 class="font-bold text-inherit">
                                تنبيه مهم
                            </h3>

                            <p class="mt-2 text-xs leading-loose">
                                WildGuard ليس خدمة طوارئ.
                                لا تعرض نفسك للخطر من أجل تقديم البلاغ.
                            </p>

                        </div>

                    </div>

                </aside>

            </div>

            {{-- Success State --}}

            <div id="report-success" class="report-success" hidden>

                <span class="report-success-icon">
                    <i data-lucide="check-circle" class="size-12"></i>
                </span>

                <h2 class="mt-6 text-3xl font-bold">
                    تم تقديم البلاغ بنجاح!
                </h2>

                <p class="mx-auto mt-4 max-w-lg leading-loose text-muted">
                    شكرًا لمساهمتك في حماية المجتمع والحياة البرية.
                    سيتم مراجعة البلاغ من قبل إدارة WildGuard.
                </p>

                <div class="report-success-reference">

                    <span class="text-sm text-muted">
                        رقم البلاغ
                    </span>

                    <strong id="report-reference"
                        class="font-english text-2xl"></strong>

                </div>

                <div class="mt-7 flex flex-wrap justify-center gap-3">

                    <a id="report-details-link" class="btn-primary">
                        عرض تفاصيل البلاغ
                    </a>

                    <a href="{{ route('user.reports.history') }}"
                        class="btn-secondary">

                        بلاغاتي السابقة

                    </a>

                    <a href="{{ route('user.reports.index') }}"
                        class="btn-secondary">

                        العودة إلى البلاغات

                    </a>

                </div>

            </div>

        </div>

    </section>

@endsection

@push('scripts')
    @vite('resources/js/user/reports/creature.js')
@endpush
