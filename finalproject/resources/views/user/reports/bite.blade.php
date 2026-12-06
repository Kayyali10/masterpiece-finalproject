
@extends('user.layouts.app')

@section('title', 'الإبلاغ عن حالة لدغ')

@section('description', 'ساهم في توثيق حالات اللدغ واللسع وتعزيز سلامة المجتمع في الأردن.')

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
                    <i data-lucide="heart-pulse" class="size-10"></i>
                </span>

                <p class="mt-5 font-english font-semibold text-[#19D39A]">
                    Bite & Sting Report
                </p>

                <h1 class="mt-4 text-3xl font-extrabold text-white md:text-5xl">
                    الإبلاغ عن حالة لدغ أو لسع
                </h1>

                <p class="mx-auto mt-4 max-w-2xl leading-loose text-[#DFF9F0]">
                    ساهم في توثيق حالات اللدغ واللسع
                    وتعزيز الوعي والسلامة المجتمعية.
                </p>

            </div>

        </div>
    </section>

    <section class="site-section">

        <div id="bite-report"
            class="site-container"
            data-login-url="{{ route('user.login') }}"
            data-history-url="{{ route('user.reports.history') }}"
            data-details-url="{{ route('user.reports.show', ['type' => 'bite', 'id' => 0]) }}">

            {{-- Emergency Notice --}}

            <div class="bite-emergency-notice" role="note">

                <span class="bite-emergency-icon">
                    <i data-lucide="shield-alert" class="size-8"></i>
                </span>

                <div>

                    <h2 class="text-lg font-bold">
                        سلامتك أهم من تقديم البلاغ
                    </h2>

                    <p class="mt-2 text-sm leading-loose">
                        إذا كنت تعرضت للتو للدغة أفعى، أو تعاني من أعراض
                        خطيرة مثل صعوبة التنفس أو فقدان الوعي،
                        اطلب الرعاية الطبية الطارئة فورًا.
                        لا تنتظر تقديم البلاغ أو مراجعته.
                    </p>

                    <p class="mt-2 text-sm font-semibold">
                        WildGuard ليس خدمة طوارئ أو تشخيص طبي.
                    </p>

                </div>

            </div>

            {{-- Guest Notice --}}

            <div id="report-guest" class="report-guest-notice mt-7" hidden>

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

            <div id="report-workspace"
                class="report-workspace mt-7" hidden>

                <div class="report-main">

                    {{-- Stepper --}}

                    <nav class="report-stepper"
                        aria-label="مراحل تقديم البلاغ">

                        @foreach([
                            ['heart-pulse', 'الحادثة'],
                            ['stethoscope', 'الرعاية الطبية'],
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

                    <form id="bite-report-form" novalidate>

                        {{-- Step 1: Incident Information --}}

                        <div class="report-form-card" data-report-step="0">

                            <span class="section-eyebrow">
                                الخطوة الأولى
                            </span>

                            <h2 class="mt-3 text-2xl font-bold">
                                معلومات الحادثة
                            </h2>

                            <p class="mt-2 text-sm leading-loose text-muted">
                                حدد الكائن الذي تسبب باللدغ أو اللسع
                                حسب معرفتك.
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
                                    placeholder="مثال: عقرب، أفعى، غير معروف"
                                    required>

                                <p class="report-field-hint">
                                    إذا لم تتمكن من تحديد الكائن،
                                    اختر غير معروف ولا تحاول الإمساك به.
                                </p>

                                <p class="report-field-error"
                                    data-error-for="creature_type" hidden></p>

                            </div>

                            <div class="mt-6">

                                <label for="report-incident-date"
                                    class="form-label">

                                    تاريخ ووقت الحادثة
                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    id="report-incident-date"
                                    name="incident_date"
                                    type="datetime-local"
                                    class="form-input"
                                    required>

                                <p class="report-field-hint">
                                    أدخل وقت حدوث اللدغ أو اللسع حسب معرفتك.
                                </p>

                                <p class="report-field-error"
                                    data-error-for="incident_date" hidden></p>

                            </div>

                        </div>

                        {{-- Step 2: Medical Information --}}

                        <div class="report-form-card" data-report-step="1" hidden>

                            <span class="section-eyebrow">
                                الخطوة الثانية
                            </span>

                            <h2 class="mt-3 text-2xl font-bold">
                                الأعراض والرعاية الطبية
                            </h2>

                            <p class="mt-2 text-sm leading-loose text-muted">
                                شارك المعلومات المتعلقة بالحادثة
                                دون إدخال بيانات شخصية غير ضرورية.
                            </p>

                            <div class="mt-6">

                                <label for="report-symptoms"
                                    class="form-label">

                                    الأعراض التي ظهرت على المصاب

                                    <span class="report-optional">
                                        اختياري
                                    </span>

                                </label>

                                <textarea
                                    id="report-symptoms"
                                    name="symptoms"
                                    rows="4"
                                    maxlength="10000"
                                    class="form-input resize-y"
                                    placeholder="صف الأعراض التي ظهرت بعد الحادثة..."></textarea>

                                <p class="report-field-hint">
                                    اكتب الأعراض التي تمت ملاحظتها فقط.
                                    هذا الحقل لا يقدم تشخيصًا طبيًا.
                                </p>

                                <p class="report-field-error"
                                    data-error-for="symptoms" hidden></p>

                            </div>

                            {{-- Medical Care --}}

                            <fieldset class="mt-7">

                                <legend class="form-label">
                                    هل تلقى المصاب الرعاية الطبية؟

                                    <span class="report-optional">
                                        اختياري
                                    </span>
                                </legend>

                                <div class="bite-medical-options">

                                    @foreach([
                                        ['1', 'check-circle', 'نعم', 'تلقى المصاب الرعاية الطبية.'],
                                        ['0', 'circle-x', 'لا', 'لم يتلق المصاب الرعاية الطبية.'],
                                        ['', 'circle-help', 'غير معروف', 'لا تتوفر معلومات عن الرعاية الطبية.']
                                    ] as [$value, $icon, $title, $description])

                                        <label class="bite-medical-option">

                                            <input
                                                type="radio"
                                                name="received_medical_care"
                                                value="{{ $value }}"
                                                @checked($value === '')>

                                            <span class="bite-medical-option-icon">
                                                <i data-lucide="{{ $icon }}"
                                                    class="size-6"></i>
                                            </span>

                                            <span class="min-w-0 flex-1">

                                                <strong class="block text-sm">
                                                    {{ $title }}
                                                </strong>

                                                <span class="mt-1 block text-xs leading-loose text-muted">
                                                    {{ $description }}
                                                </span>

                                            </span>

                                        </label>

                                    @endforeach

                                </div>

                                <p class="report-field-error"
                                    data-error-for="received_medical_care"
                                    hidden></p>

                            </fieldset>

                            {{-- Optional Injury Image --}}

                            <div class="mt-7 border-t border-border pt-6">

                                <h3 class="text-lg font-bold">
                                    صورة الإصابة

                                    <span class="report-optional">
                                        اختياري
                                    </span>
                                </h3>

                                <p class="mt-2 text-sm leading-loose text-muted">
                                    يمكنك إرفاق صورة موجودة لديك إذا رغبت بذلك.
                                    تجنب إظهار الوجه أو البيانات الشخصية.
                                </p>

                                <div class="bite-privacy-notice">

                                    <i data-lucide="lock-keyhole"
                                        class="size-5 shrink-0"></i>

                                    <p>
                                        يتم تخزين صورة الإصابة بشكل خاص،
                                        ويقتصر الوصول إليها على صاحب البلاغ
                                        والإدارة المخولة.
                                    </p>

                                </div>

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

                                <div id="report-drop-zone"
                                    class="report-drop-zone">

                                    <span class="report-upload-icon">
                                        <i data-lucide="image-plus"
                                            class="size-10"></i>
                                    </span>

                                    <h3 class="mt-5 text-xl font-bold">
                                        إرفاق صورة الإصابة
                                    </h3>

                                    <p class="mt-2 text-sm text-muted">
                                        JPG, PNG, WEBP — حتى 5 MB بعد الضغط
                                    </p>

                                    <div class="mt-6 flex flex-wrap justify-center gap-3">

                                        <button
                                            id="report-browse-image"
                                            type="button"
                                            class="btn-primary">

                                            <i data-lucide="upload"
                                                class="size-5"></i>

                                            اختيار صورة

                                        </button>

                                        <button
                                            id="report-capture-image"
                                            type="button"
                                            class="btn-secondary">

                                            <i data-lucide="camera"
                                                class="size-5"></i>

                                            التقاط صورة

                                        </button>

                                    </div>

                                </div>

                                <div id="report-image-preview"
                                    class="report-image-preview" hidden>

                                    <img id="report-preview-img"
                                        alt="معاينة صورة الإصابة">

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

                            </div>

                        </div>

                        {{-- Step 3: Incident Location --}}

                        <div class="report-form-card" data-report-step="2" hidden>

                            <span class="section-eyebrow">
                                الخطوة الثالثة
                            </span>

                            <h2 class="mt-3 text-2xl font-bold">
                                موقع الحادثة
                            </h2>

                            <p class="mt-2 text-sm leading-loose text-muted">
                                أدخل المكان الذي حدث فيه اللدغ أو اللسع،
                                وليس بالضرورة موقعك الحالي.
                            </p>

                            <div class="report-location-grid">

                                <div>

                                    <label for="report-governorate"
                                        class="form-label">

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

                                    <label for="report-area"
                                        class="form-label">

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

                                <label for="report-landmark"
                                    class="form-label">

                                    أقرب معلم

                                    <span class="report-optional">
                                        اختياري
                                    </span>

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

                                    <span class="report-optional">
                                        اختياري
                                    </span>

                                </h3>

                                <p class="mt-2 text-sm leading-loose text-muted">
                                    حدد موقع الحادثة على الخريطة،
                                    أو استخدم موقعك الحالي إذا كنت في المكان نفسه.
                                </p>

                                <div id="report-map"
                                    class="report-map"></div>

                                <div class="mt-4 flex flex-wrap gap-3">

                                    <button
                                        id="report-locate"
                                        type="button"
                                        class="btn-primary">

                                        <i data-lucide="locate-fixed"
                                            class="size-5"></i>

                                        استخدم موقعي الحالي

                                    </button>

                                    <button
                                        id="report-clear-location"
                                        type="button"
                                        class="btn-secondary"
                                        disabled>

                                        <i data-lucide="trash-2"
                                            class="size-5"></i>

                                        إزالة الموقع

                                    </button>

                                </div>

                                <div class="report-coordinate-grid">

                                    <div class="report-coordinate">

                                        <span>Latitude</span>

                                        <strong id="report-latitude-display"
                                            dir="ltr">—</strong>

                                    </div>

                                    <div class="report-coordinate">

                                        <span>Longitude</span>

                                        <strong id="report-longitude-display"
                                            dir="ltr">—</strong>

                                    </div>

                                </div>

                                <input
                                    id="report-latitude"
                                    name="latitude"
                                    type="hidden">

                                <input
                                    id="report-longitude"
                                    name="longitude"
                                    type="hidden">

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

                                <label for="report-description"
                                    class="form-label">

                                    وصف الحادثة
                                    <span class="text-danger">*</span>

                                </label>

                                <textarea
                                    id="report-description"
                                    name="description"
                                    rows="5"
                                    maxlength="10000"
                                    class="form-input resize-y"
                                    placeholder="صف ظروف الحادثة والمعلومات التي تعرفها عنها..."
                                    required></textarea>

                                <div class="mt-2 flex justify-between gap-3">

                                    <p class="text-xs text-muted">
                                        تجنب إدخال أسماء المصابين
                                        أو معلوماتهم الشخصية.
                                    </p>

                                    <span id="report-description-count"
                                        class="text-xs text-muted">

                                        0 / 10000

                                    </span>

                                </div>

                                <p class="report-field-error"
                                    data-error-for="description" hidden></p>

                            </div>

                            {{-- Review Summary --}}

                            <div class="report-review">

                                <h3 class="flex items-center gap-3 text-lg font-bold">

                                    <i data-lucide="clipboard-check"
                                        class="size-6 text-secondary"></i>

                                    ملخص البلاغ

                                </h3>

                                <dl class="report-review-grid">

                                    @foreach([
                                        'creature_type' => 'نوع الكائن',
                                        'incident_date' => 'تاريخ الحادثة',
                                        'symptoms' => 'الأعراض',
                                        'received_medical_care' => 'الرعاية الطبية',
                                        'governorate' => 'المحافظة',
                                        'area' => 'المنطقة',
                                        'landmark' => 'أقرب معلم',
                                        'location' => 'الموقع الجغرافي',
                                        'image' => 'الصورة المرفقة',
                                        'description' => 'وصف الحادثة'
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
                                    وأن لدي الإذن بمشاركة المعلومات والصورة المرفقة،
                                    وأفهم أن البلاغ لا يمثل طلب استجابة طارئة.
                                </span>

                            </label>

                        </div>

                        {{-- Global Error --}}

                        <div id="report-error"
                            class="report-error"
                            role="alert"
                            hidden></div>

                        {{-- Form Navigation --}}

                        <div class="report-form-navigation">

                            <button
                                id="report-prev"
                                type="button"
                                class="btn-secondary"
                                disabled>

                                <i data-lucide="arrow-right"
                                    class="size-5"></i>

                                السابق

                            </button>

                            <span id="report-step-counter"
                                class="text-sm text-muted">

                                1 / 4

                            </span>

                            <button
                                id="report-next"
                                type="button"
                                class="btn-primary">

                                التالي

                                <i data-lucide="arrow-left"
                                    class="size-5"></i>

                            </button>

                            <button
                                id="report-submit"
                                type="submit"
                                class="btn-primary"
                                hidden>

                                <i data-lucide="send"
                                    class="size-5"></i>

                                <span>إرسال البلاغ</span>

                            </button>

                        </div>

                    </form>

                </div>

                {{-- Sidebar --}}

                <aside class="report-sidebar">

                    <div class="report-guide-card">

                        <span class="icon-box">
                            <i data-lucide="shield-check"
                                class="size-6"></i>
                        </span>

                        <h2 class="mt-5 text-xl font-bold">
                            قبل تقديم البلاغ
                        </h2>

                        <div class="mt-6 space-y-5">

                            @foreach([
                                [
                                    'heart-pulse',
                                    'الرعاية الطبية أولًا',
                                    'لا تؤخر طلب الرعاية الطبية من أجل تقديم البلاغ.'
                                ],
                                [
                                    'clipboard-list',
                                    'قدم معلومات دقيقة',
                                    'اكتب المعلومات التي تعرفها دون تخمين.'
                                ],
                                [
                                    'lock-keyhole',
                                    'حافظ على الخصوصية',
                                    'تجنب مشاركة البيانات الشخصية أو صور الآخرين دون إذن.'
                                ],
                                [
                                    'map-pin',
                                    'حدد مكان الحادثة',
                                    'أدخل المكان الذي حدث فيه اللدغ أو اللسع.'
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

                        <i data-lucide="lock-keyhole"
                            class="size-6 shrink-0"></i>

                        <div>

                            <h3 class="font-bold text-inherit">
                                خصوصية البلاغ
                            </h3>

                            <p class="mt-2 text-xs leading-loose">
                                لا يتم إرسال صور الإصابات إلى خدمات
                                الذكاء الاصطناعي ضمن نموذج بلاغ اللدغ.
                            </p>

                        </div>

                    </div>

                </aside>

            </div>

            {{-- Success State --}}

            <div id="report-success"
                class="report-success mt-7" hidden>

                <span class="report-success-icon">

                    <i data-lucide="check-circle"
                        class="size-12"></i>

                </span>

                <h2 class="mt-6 text-3xl font-bold">
                    تم تقديم البلاغ بنجاح!
                </h2>

                <p class="mx-auto mt-4 max-w-lg leading-loose text-muted">
                    شكرًا لمساهمتك في تعزيز سلامة المجتمع.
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

                    <a id="report-details-link"
                        class="btn-primary">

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
    @vite('resources/js/user/reports/bite.js')
@endpush
