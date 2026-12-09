<section id="donation-form"
         class="donation-form-section"
         aria-labelledby="donation-form-title">

    <div class="site-container">

        {{-- Section Heading --}}
        <div class="donation-section-heading">

            <span class="donation-section-eyebrow">
                <i data-lucide="heart-handshake"
                   class="size-5">
                </i>

                كل مساهمة تصنع فرقًا
            </span>

            <h2 id="donation-form-title">
                كن جزءًا من
                <span>إنقاذ حياة</span>
            </h2>

            <p>
                مهما كان حجم مساهمتك، يمكنك المشاركة
                في دعم جهود توفير الأمصال المضادة
                للسموم للمصابين في الأردن.
            </p>

        </div>


        <div class="donation-form-grid">

            {{-- Donation Information --}}
            <div class="donation-information">

                <div class="donation-information-icon">

                    <i data-lucide="heart-pulse"></i>

                </div>

                <h3>
                    مساهمتك تحمل الأمل
                </h3>

                <p class="donation-information-description">

                    نسعى من خلال مبادرة WildGuard إلى
                    المساهمة في توفير الأمصال المضادة
                    للسموم ودعم وصول المصابين بلدغات
                    الأفاعي ولسعات العقارب ولدغات العناكب
                    إلى العلاج المناسب.

                </p>


                <div class="donation-benefits">

                    {{-- Benefit 1 --}}
                    <article class="donation-benefit">

                        <div class="donation-benefit-icon">

                            <i data-lucide="syringe"></i>

                        </div>

                        <div>

                            <h4>
                                دعم توفير الأمصال
                            </h4>

                            <p>
                                المساهمة في توفير العلاج
                                المضاد للسموم حسب الحاجة الطبية.
                            </p>

                        </div>

                    </article>


                    {{-- Benefit 2 --}}
                    <article class="donation-benefit">

                        <div class="donation-benefit-icon">

                            <i data-lucide="heart-handshake"></i>

                        </div>

                        <div>

                            <h4>
                                مساندة المصابين
                            </h4>

                            <p>
                                دعم جهود مساعدة المصابين
                                في الحصول على العلاج المناسب.
                            </p>

                        </div>

                    </article>


                    {{-- Benefit 3 --}}
                    <article class="donation-benefit">

                        <div class="donation-benefit-icon">

                            <i data-lucide="hospital"></i>

                        </div>

                        <div>

                            <h4>
                                دعم الوصول للرعاية الطبية
                            </h4>

                            <p>
                                المساهمة في تحسين فرص
                                الوصول إلى العلاج بالتنسيق
                                المستهدف مع الجهات المختصة.
                            </p>

                        </div>

                    </article>

                </div>


                {{-- Medical Note --}}
                <div class="donation-medical-note">

                    <i data-lucide="info"
                       class="size-5 shrink-0">
                    </i>

                    <p>
                        تختلف الحاجة إلى الأمصال حسب
                        نوع السم وشدة الإصابة، ويحدد
                        الطبيب المختص العلاج المناسب
                        لكل حالة.
                    </p>

                </div>

            </div>


            {{-- Donation Card --}}
            <div class="donation-card">

                {{-- Card Header --}}
                <div class="donation-card-header">

                    <div class="donation-card-icon">

                        <i data-lucide="hand-heart"></i>

                    </div>

                    <div>

                        <h3>
                            حدد مبلغ مساهمتك
                        </h3>

                        <p>
                            اختر المبلغ المناسب لك
                        </p>

                    </div>

                </div>


                {{-- Donation Type --}}
                <div class="donation-type">

                    <i data-lucide="heart"
                       class="size-4">
                    </i>

                    تبرع لمرة واحدة

                </div>


                {{-- Donation Amount Options --}}
                <fieldset class="donation-amount-fieldset">

                    <legend class="donation-field-label">
                        مبلغ التبرع
                    </legend>

                    <div class="donation-amount-grid">

                        @foreach ([5, 10, 20, 50, 100] as $amount)

                            <label class="donation-amount-option">

                                <input
                                    type="radio"
                                    name="donation_amount"
                                    value="{{ $amount }}"
                                    class="donation-amount-input"
                                    @checked($amount === 20)
                                >

                                <span class="donation-amount-content">

                                    <strong>
                                        {{ $amount }}
                                    </strong>

                                    <small>
                                        د.أ
                                    </small>

                                </span>

                            </label>

                        @endforeach


                        {{-- Custom Amount --}}
                        <label class="donation-amount-option">

                            <input
                                type="radio"
                                name="donation_amount"
                                value="custom"
                                class="donation-amount-input"
                            >

                            <span class="donation-amount-content">

                                <i data-lucide="pencil"
                                   class="size-5">
                                </i>

                                <small>
                                    مبلغ آخر
                                </small>

                            </span>

                        </label>

                    </div>

                </fieldset>


                {{-- Custom Amount Field --}}
                <div id="donation-custom-wrapper"
                     class="donation-custom-wrapper"
                     hidden>

                    <label for="donation-custom-amount"
                           class="donation-field-label">

                        أدخل مبلغ التبرع

                    </label>

                    <div class="donation-custom-input-wrapper">

                        <input
                            id="donation-custom-amount"
                            type="number"
                            min="1"
                            max="1000"
                            step="0.001"
                            inputmode="decimal"
                            placeholder="0.000"
                            aria-describedby="donation-amount-hint donation-amount-error"
                            disabled
                        >

                        <span>JOD</span>

                    </div>

                    <p id="donation-amount-hint"
                       class="donation-field-hint">

                        الحد الأدنى التجريبي 1 دينار،
                        والحد الأعلى 1,000 دينار أردني.

                    </p>

                    <p id="donation-amount-error"
                       class="donation-field-error"
                       role="alert"
                       hidden>
                    </p>

                </div>


                {{-- Donation Summary --}}
                <div class="donation-summary">

                    <div class="donation-summary-header">

                        <i data-lucide="receipt-text"
                           class="size-5">
                        </i>

                        <h4>
                            ملخص التبرع
                        </h4>

                    </div>


                    <div class="donation-summary-row">

                        <span>
                            نوع المساهمة
                        </span>

                        <strong>
                            تبرع لمرة واحدة
                        </strong>

                    </div>


                    <div class="donation-summary-row">

                        <span>
                            العملة
                        </span>

                        <strong>
                            الدينار الأردني
                        </strong>

                    </div>


                    <div class="donation-summary-divider"></div>


                    <div class="donation-summary-total">

                        <span>
                            مبلغ مساهمتك
                        </span>

                        <strong aria-live="polite">

                            <span id="donation-total">
                                20.000
                            </span>

                            <small>د.أ</small>

                        </strong>

                    </div>

                </div>


                {{-- Payment Button --}}
                <button
                    id="donation-checkout-button"
                    type="button"
                    class="donation-checkout-button"
                    aria-describedby="donation-payment-notice"
                    disabled
                >

                    <i data-lucide="hand-heart"
                       class="size-5">
                    </i>

                    <span>
                        متابعة إلى الدفع
                    </span>

                    <i data-lucide="arrow-left"
                       class="size-5">
                    </i>

                </button>


                {{-- Payment Notice --}}
                <div id="donation-payment-notice"
                     class="donation-payment-notice">

                    <i data-lucide="lock-keyhole"
                       class="size-4">
                    </i>

                    <span>
                        سيتم تفعيل الدفع الإلكتروني قريبًا.
                    </span>

                </div>


                {{-- Donation History --}}
                <div class="donation-card-footer">

                    <a href="{{ route('user.donations.history') }}">

                        <i data-lucide="history"
                           class="size-4">
                        </i>

                        عرض سجل تبرعاتي

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>