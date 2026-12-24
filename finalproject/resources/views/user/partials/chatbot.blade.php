
<div id="wildguard-chatbot"
    class="wildguard-chatbot"
    data-welcome="{{ config('chatbot.messages.welcome') }}"
    data-history-limit="{{ config('chatbot.limits.history') }}"
    data-login-url="{{ route('user.login') }}"
    dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">

    <button id="chatbot-launcher"
        class="chatbot-launcher"
        type="button"
        aria-label="{{ __('فتح محادثة رائد') }}"
        aria-expanded="false"
        aria-controls="chatbot-panel">

        <span class="chatbot-launcher-label">{{ __('اسأل رائد') }}</span>

        <span class="chatbot-launcher-avatar">
            <img src="{{ asset('assets/user/images/brand/raed.png') }}"
                alt="{{ __('رائد') }}"
                width="100"
                height="100">
        </span>
    </button>

    <section id="chatbot-panel"
        class="chatbot-panel"
        role="dialog"
        aria-labelledby="chatbot-title"
        hidden>

        <header class="chatbot-header">
            <div class="chatbot-header-profile">
                <div class="chatbot-avatar">
                    <img src="{{ asset('assets/user/images/brand/raed.png') }}"
                        alt=""
                        width="48"
                        height="48"
                        loading="lazy">
                </div>

                <div>
                    <h2 id="chatbot-title">{{ __('رائد | مستكشف WildGuard') }}</h2>

                    <p class="chatbot-subtitle">
                        <span class="chatbot-status-dot"></span>{{ __('مساعدك الذكي في عالم الطبيعة') }}</p>
                </div>
            </div>

            <div class="chatbot-header-actions">
                <button id="chatbot-reset"
                    type="button"
                    title="{{ __('محادثة جديدة') }}"
                    aria-label="{{ __('محادثة جديدة') }}">
                    <i data-lucide="rotate-ccw" class="size-4"></i>
                </button>

                <button id="chatbot-close"
                    type="button"
                    aria-label="{{ __('إغلاق المحادثة') }}">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
        </header>

        <div id="chatbot-messages"
            class="chatbot-messages"
            role="log"
            aria-live="polite">

            <div id="chatbot-welcome" class="chatbot-welcome">
                <img src="{{ asset('assets/user/images/brand/raed.png') }}"
                    class="chatbot-welcome-image"
                    alt="{{ __('رائد مستكشف WildGuard') }}"
                    loading="lazy"
                    width="120"
                    height="120">

                <h3>{{ __('أهلًا بك، أنا رائد!') }}</h3>

                <p>{{ __('رفيقك في استكشاف الحياة البرية. كيف يمكنني مساعدتك اليوم؟') }}</p>
            </div>

            <div id="chatbot-quick-actions" class="chatbot-quick-actions">
                @foreach([
                    [
                        'book-open',
                        'استكشف الكائنات',
                        'ما أبرز الكائنات البرية في الأردن؟'
                    ],
                    [
                        'shield-check',
                        'الوقاية والسلامة',
                        'كيف أحمي نفسي من الأفاعي والعقارب؟'
                    ],
                    [
                        'scan-line',
                        'التعرف الذكي',
                        'كيف أستخدم ميزة التعرف الذكي؟'
                    ],
                    [
                        'heart-pulse',
                        'الإسعافات الأولية',
                        'ما إرشادات السلامة العامة عند التعرض للدغات؟'
                    ]
                ] as [$icon, $label, $message])

                    <button type="button"
                        class="chatbot-quick-action"
                        data-message="{{ $message }}">

                        <i data-lucide="{{ $icon }}" class="size-5"></i>
                        <span>{{ __($label) }}</span>
                    </button>

                @endforeach
            </div>

            <div id="chatbot-conversation"></div>

            <div id="chatbot-typing" class="chatbot-typing" role="status" hidden>
                <span></span>
                <span></span>
                <span></span>

                <small>{{ __('رائد يجهز الإجابة...') }}</small>
            </div>
        </div>

        <div id="chatbot-error" class="chatbot-error" role="alert" hidden></div>

        <div id="chatbot-guest" class="chatbot-guest" hidden>
            <p>{{ __('سجل دخولك لتبدأ المحادثة مع رائد.') }}</p>

            <a href="{{ route('user.login') }}" class="btn-primary">{{ __('تسجيل الدخول') }}</a>
        </div>

        <footer class="chatbot-footer">
            <form id="chatbot-form" class="chatbot-form">

                <textarea id="chatbot-input"
                    rows="1"
                    maxlength="{{ config('chatbot.limits.message_length') }}"
                    placeholder="{{ __('اكتب سؤالك لرائد...') }}"
                    aria-label="{{ __('رسالتك إلى رائد') }}"
                    required></textarea>

                <button id="chatbot-send"
                    type="submit"
                    class="chatbot-send"
                    aria-label="{{ __('إرسال الرسالة') }}"
                    disabled>

                    <i data-lucide="send" class="size-5"></i>
                </button>
            </form>

            <p class="chatbot-disclaimer">{{ __('رائد مساعد بالذكاء الاصطناعي، وقد يخطئ. لا تنتظر رده في حالات الطوارئ.') }}</p>

            <p class="chatbot-privacy">{{ __('تُرسل الرسائل إلى خدمة Gemini لمعالجتها. تجنب مشاركة معلوماتك الشخصية.') }}</p>
        </footer>
    </section>
</div>
