<section id="donation-faq"
         class="donation-faq-section"
         aria-labelledby="donation-faq-title">

    <div class="site-container">

        {{-- Section Heading --}}
        <div class="donation-section-heading">

            <span class="donation-section-eyebrow">

                <i data-lucide="message-circle-question"
                   class="size-5">
                </i>

                نحن هنا لمساعدتك

            </span>

            <h2 id="donation-faq-title">

                الأسئلة

                <span>الشائعة</span>

            </h2>

            <p>
                تعرف على هدف مبادرة التبرعات وآلية المساهمة
                في دعم توفير الأمصال المضادة للسموم.
            </p>

        </div>


        @php

            $questions = [

                [
                    'question' =>
                        'ما الهدف الأساسي من التبرعات؟',

                    'answer' =>
                        'تهدف المبادرة إلى دعم توفير الأمصال
                         المضادة للسموم وتحسين فرص حصول
                         المصابين بلدغات الأفاعي ولسعات العقارب
                         ولدغات العناكب على العلاج المناسب.',
                ],

                [
                    'question' =>
                        'هل جميع المصابين بحاجة إلى مصل؟',

                    'answer' =>
                        'لا، تختلف الحاجة إلى المصل حسب
                         نوع السم وشدة الإصابة، ويحدد الطبيب
                         المختص العلاج المناسب لكل حالة.',
                ],

                [
                    'question' =>
                        'هل يمكنني اختيار مبلغ التبرع؟',

                    'answer' =>
                        'نعم، يمكنك اختيار أحد مبالغ التبرع
                         المحددة أو إدخال مبلغ مخصص ضمن
                         الحدود المتاحة.',
                ],

                [
                    'question' =>
                        'هل يمكنني التبرع دون تسجيل الدخول؟',

                    'answer' =>
                        'يمكنك تصفح صفحة التبرعات دون حساب.
                         وعند تفعيل الدفع الإلكتروني، سيتطلب
                         إتمام التبرع تسجيل الدخول حتى تتمكن
                         من متابعة مساهماتك.',
                ],

                [
                    'question' =>
                        'كيف يمكنني إتمام عملية الدفع؟',

                    'answer' =>
                        'الدفع الإلكتروني غير متاح حاليًا.
                         سيتم تفعيله بعد استكمال تجهيز
                         واختبار بوابة الدفع الإلكتروني.',
                ],

                [
                    'question' =>
                        'كيف يمكنني متابعة تبرعاتي؟',

                    'answer' =>
                        'يمكنك الاطلاع على سجل مساهماتك
                         وحالة عمليات الدفع من خلال صفحة
                         تبرعاتي في حسابك.',
                ],

                [
                    'question' =>
                        'هل يمكن تخصيص تبرعي لمصاب معين؟',

                    'answer' =>
                        'الهدف الحالي للمبادرة هو إنشاء
                         صندوق دعم موحد لتوفير الأمصال،
                         وليس جمع التبرعات لحالات فردية.',
                ],

                [
                    'question' =>
                        'هل المبادرة بديل عن العلاج الطبي؟',

                    'answer' =>
                        'لا، المبادرة ليست جهة علاجية
                         أو خدمة طوارئ. عند الاشتباه بلدغة
                         أو لسعة سامة، يجب طلب الرعاية
                         الطبية العاجلة وعدم انتظار التبرعات.',
                ],

            ];

        @endphp


        {{-- FAQ Accordion --}}
        <div class="donation-faq-list">

            @foreach ($questions as $item)

                <details
                    class="donation-faq-item"
                    name="wildguard-donation-faq"
                    @if ($loop->first) open @endif
                >

                    <summary class="donation-faq-question">

                        <span>

                            {{ $item['question'] }}

                        </span>

                        <span class="donation-faq-toggle"
                              aria-hidden="true">

                            <i data-lucide="plus"></i>

                        </span>

                    </summary>


                    <div class="donation-faq-answer">

                        <p>

                            {{ $item['answer'] }}

                        </p>

                    </div>

                </details>

            @endforeach

        </div>


        {{-- Final CTA --}}
        <div class="donation-final-cta">

            <div class="donation-final-icon">

                <i data-lucide="heart-handshake"></i>

            </div>

            <h2>
                معًا ندعم الأمل والحياة
            </h2>

            <p>
                كن جزءًا من مبادرة WildGuard لدعم توفير
                الأمصال المضادة للسموم ومساندة المصابين.
            </p>

            <div class="donation-final-actions">

                <a href="#donation-form"
                   class="donation-final-button">

                    <i data-lucide="hand-heart"
                       class="size-5">
                    </i>

                    اختر مبلغ مساهمتك

                </a>

                <a href="{{ route('user.donations.history') }}"
                   class="donation-final-secondary">

                    <i data-lucide="history"
                       class="size-5">
                    </i>

                    تبرعاتي

                </a>

            </div>

        </div>

    </div>

</section>