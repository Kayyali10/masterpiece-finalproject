<section id="donation-impact"
         class="donation-impact-section"
         aria-labelledby="donation-impact-title">

    <div class="site-container">

        {{-- Section Heading --}}
        <div class="donation-section-heading">

            <span class="donation-section-eyebrow">

                <i data-lucide="heart-handshake"
                   class="size-5">
                </i>

                أثر مساهمتك

            </span>

            <h2 id="donation-impact-title">

                لمن نمد

                <span>يد العون؟</span>

            </h2>

            <p>
                نسعى إلى دعم توفير الأمصال والعلاج المناسب
                للمصابين بلدغات ولسعات الكائنات السامة في الأردن.
            </p>

        </div>


        {{-- Beneficiaries Data --}}
        @php

            $beneficiaries = [

                [
                    'title' => 'مصابو لدغات الأفاعي',

                    'image' => 'snake.jpg',

                    'description' =>
                        'المساهمة في دعم توفير الأمصال المناسبة
                         للمصابين بالتسمم الناتج عن لدغات
                         الأفاعي السامة.',
                ],

                [
                    'title' => 'مصابو لسعات العقارب',

                    'image' => 'scorpion.jpg',

                    'description' =>
                        'دعم توفير العلاج المناسب للمصابين
                         بلسعات العقارب، بما في ذلك الأمصال
                         عندما تستدعي الحالة استخدامها طبيًا.',
                ],

                [
                    'title' => 'مصابو لدغات العناكب',

                    'image' => 'spider.jpg',

                    'description' =>
                        'المساهمة في دعم وصول المصابين
                         بلدغات العناكب السامة إلى العلاج المناسب،
                         بما في ذلك الأمصال عند الحاجة وتوفرها.',
                ],

            ];

        @endphp


        {{-- Beneficiaries Cards --}}
        <div class="donation-impact-grid">

            @foreach ($beneficiaries as $beneficiary)

                <article class="donation-impact-card">

                    {{-- Card Image --}}
                    <div class="donation-impact-image">

                        @if (is_file(public_path(
                            'assets/user/images/donations/'
                            . $beneficiary['image']
                        )))

                            <img
                                src="{{ asset(
                                    'assets/user/images/donations/'
                                    . $beneficiary['image']
                                ) }}"
                                alt="{{ $beneficiary['title'] }}"
                                loading="lazy"
                                decoding="async"
                            >

                        @else

                            <div class="donation-impact-placeholder"
                                 aria-hidden="true">

                                <i data-lucide="shield-check"></i>

                            </div>

                        @endif

                    </div>


                    {{-- Card Content --}}
                    <div class="donation-impact-card-content">

                        <div class="donation-impact-icon">

                            <i data-lucide="heart-pulse"></i>

                        </div>

                        <h3>
                            {{ $beneficiary['title'] }}
                        </h3>

                        <p>
                            {{ $beneficiary['description'] }}
                        </p>

                    </div>

                </article>

            @endforeach

        </div>


        {{-- Medical Information --}}
        <div class="donation-antivenom-info">

            <div class="donation-antivenom-icon">

                <i data-lucide="syringe"></i>

            </div>

            <div class="donation-antivenom-content">

                <h3>
                    ما هي الأمصال المضادة للسموم؟
                </h3>

                <p>
                    الأمصال المضادة للسموم مستحضرات طبية تحتوي
                    على أجسام مضادة تساعد على معادلة سموم معينة.
                    ويعتمد استخدامها على نوع السم وشدة الإصابة
                    وتقييم الطبيب المختص.
                </p>

                <p>
                    تسعى مبادرة WildGuard إلى المساهمة في دعم
                    توفير هذه العلاجات وتحسين فرص وصول المصابين
                    إليها بالتنسيق المستهدف مع الجهات الطبية المختصة.
                </p>

            </div>

        </div>


        {{-- How It Works --}}
        <section class="donation-process"
                 aria-labelledby="donation-process-title">

            <div class="donation-process-heading">

                <span>
                    هدفنا الإنساني
                </span>

                <h2 id="donation-process-title">

                    من مساهمتك إلى دعم المصابين

                </h2>

                <p>
                    آلية العمل المستهدفة لمبادرة WildGuard
                    لدعم توفير الأمصال المضادة للسموم.
                </p>

            </div>


            @php

                $steps = [

                    [
                        'icon' => 'hand-coins',

                        'title' => 'مساهمتك المالية',

                        'description' =>
                            'اختيار مبلغ التبرع المناسب لك.',
                    ],

                    [
                        'icon' => 'syringe',

                        'title' => 'دعم توفير الأمصال',

                        'description' =>
                            'توجيه المساهمات لدعم توفير العلاج.',
                    ],

                    [
                        'icon' => 'hospital',

                        'title' => 'التنسيق الطبي',

                        'description' =>
                            'التنسيق المستهدف مع الجهات المختصة.',
                    ],

                    [
                        'icon' => 'heart-pulse',

                        'title' => 'مساندة المصابين',

                        'description' =>
                            'دعم فرص الوصول للعلاج المناسب.',
                    ],

                ];

            @endphp


            <div class="donation-process-grid">

                @foreach ($steps as $step)

                    <article class="donation-process-step">

                        <span class="donation-process-number">

                            {{ str_pad(
                                (string) $loop->iteration,
                                2,
                                '0',
                                STR_PAD_LEFT
                            ) }}

                        </span>

                        <div class="donation-process-icon">

                            <i data-lucide="{{ $step['icon'] }}"></i>

                        </div>

                        <h3>
                            {{ $step['title'] }}
                        </h3>

                        <p>
                            {{ $step['description'] }}
                        </p>

                    </article>

                @endforeach

            </div>


            <div class="donation-process-action">

                <a href="#donation-form"
                   class="donation-process-button">

                    <i data-lucide="hand-heart"
                       class="size-5">
                    </i>

                    ساهم في دعم المبادرة

                    <i data-lucide="arrow-left"
                       class="size-5">
                    </i>

                </a>

            </div>

        </section>

    </div>

</section>