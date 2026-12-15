@extends('user.layouts.app')

@php
    $en = app()->getLocale() === 'en';
    $t = fn ($ar, $english) => $en ? $english : $ar;
    $encyclopedia = route('user.encyclopedia.index');
    $formats = $t('JPG وPNG وWebP حتى 20 ميجابايت قبل الضغط و5 ميجابايت بعده.', 'JPG, PNG or WebP up to 20 MB before compression and 5 MB after.');
    $disclaimer = $t('التعرف الذكي أداة مساعدة، ولا يغني عن رأي المختصين أو الإرشادات الطبية.', 'AI identification is an assistive tool and does not replace professional expertise or medical guidance.');
@endphp

@section('title', __('navigation.identify'))
@section('description', $t('تعرّف على الأنواع المحتملة من صور الكائنات البرية.', 'Explore possible wildlife matches from a photograph.'))
@push('styles')
    @vite('resources/css/user/identification.css')
@endpush

@section('content')
<div class="wild-id">
    <section class="id-hero">
        <div class="site-container id-stage">
            <div class="id-copy">
                <span class="id-kicker"><i data-lucide="sparkles"></i>{{ $t('التعرف بالذكاء الاصطناعي', 'AI-POWERED WILDLIFE IDENTIFICATION') }}</span>
                <h1>{{ $t('تعرّف على الكائنات', 'Discover Wildlife') }}<br><em>{{ $t('بذكاء', 'Through AI') }}</em></h1>
                <p>{{ $t('اكتشف الأنواع المحتملة للأفاعي والعقارب والعناكب باستخدام الذكاء الاصطناعي، وتعرّف على معلوماتها العلمية وإرشادات السلامة.', 'Identify possible wildlife species through AI-assisted image analysis and explore scientific information and safety guidance.') }}</p>
                <div class="id-actions">
                    <a class="btn-accent" href="#studio"><i data-lucide="scan-line"></i>{{ $t('ابدأ التحليل', 'Start Identification') }}</a>
                    <a class="btn-secondary" href="{{ $encyclopedia }}"><i data-lucide="book-open"></i>{{ $t('استكشف الموسوعة', 'Explore Encyclopedia') }}</a>
                </div>
            </div>
            <div class="id-scene" aria-hidden="true">
                <img class="id-main-photo" src="{{ asset('assets/user/images/donations/snake.jpg') }}" fetchpriority="high" alt="">
                <div class="id-frame"></div>
                <span class="id-glass"><i data-lucide="focus"></i>{{ $t('تحليل الصور', 'Image analysis') }}</span>
                <div class="id-samples">
                    @foreach(['scorpion' => $t('العقارب','Scorpions'), 'spider' => $t('العناكب','Spiders')] as $photo => $name)
                        <span><img src="{{ asset("assets/user/images/donations/$photo.jpg") }}" alt="">{{ $name }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    <div class="site-container">
        <div class="id-strip">
            @foreach([
                ['scan-line', $t('التعرّف الذكي','AI identification'), $t('اقتراحات من صورة الكائن','Possible matches from a photo')],
                ['book-open', $t('معلومات علمية','Scientific information'), $t('أسماء وخصائص الأنواع','Species names and traits')],
                ['shield-check', $t('إرشادات السلامة','Safety guidance'), $t('احتياطات عند المشاهدة','Precautions for sightings')],
                ['map-pin', $t('بلاغات المشاهدة','Wildlife reporting'), $t('توثيق المشاهدة وموقعها','Record a sighting and its location')]
            ] as [$icon,$title,$text])
                <div><i data-lucide="{{ $icon }}"></i><div><strong>{{ $title }}</strong><p>{{ $text }}</p></div></div>
            @endforeach
        </div>
        <section id="studio" tabindex="-1">
            <div id="id-entry">
                <header class="id-heading">
                    <span class="id-kicker" lang="en">WILDGUARD AI STUDIO</span>
                    <h2>{{ $t('اكتشف هوية الكائن','Identify a Wildlife Species') }}</h2>
                    <p>{{ $t('ارفع صورة واضحة للكائن ودع الذكاء الاصطناعي يساعدك في التعرف على نوعه المحتمل.', 'Upload a clear photo so AI can suggest a possible match.') }}</p>
                </header>
                <div class="id-work">
                    <form id="identify-form" class="id-panel">
                        <input id="image-input" aria-label="{{ $t('اختيار صورة','Choose Image') }}" type="file" accept="image/jpeg,image/png,image/webp" hidden>
                        <input id="camera-input" type="file" accept="image/*" capture="environment" aria-label="{{ $t('الكاميرا','Camera') }}" hidden>
                        <div id="drop-zone">
                            <i data-lucide="image-plus"></i>
                            <h3>{{ $t('اسحب الصورة وأفلتها هنا','Drag and drop an image here') }}</h3>
                            <p>{{ $t('أو اختر صورة من جهازك','Or select a photo from your device') }}</p>
                            <div class="id-actions">
                                <button id="browse-image" type="button" class="btn-primary" aria-describedby="id-formats"><i data-lucide="upload"></i>{{ $t('اختيار صورة','Choose Image') }}</button>
                                <button id="capture-image" type="button" class="btn-secondary"><i data-lucide="camera"></i>{{ $t('الكاميرا','Use Camera') }}</button>
                            </div>
                            <p id="id-formats">{{ $formats }}</p>
                        </div>
                        <div id="preview-wrapper" tabindex="-1" hidden>
                            <div class="id-view">
                                <img id="image-preview" alt="{{ $t('معاينة الصورة المختارة','Selected image preview') }}">
                                <div id="scan-overlay" hidden aria-hidden="true"><div class="id-frame"></div></div>
                            </div>
                            <div id="preview-actions">
                                <p class="id-file"><i data-lucide="circle-check"></i>{{ $t('جاهزة للتحليل','Ready for analysis') }} <bdi id="image-name"></bdi> · <bdi id="image-size"></bdi></p>
                                <div class="id-actions">
                                    <button id="analyze-button" class="btn-primary" type="submit"><i data-lucide="scan-line"></i><span>{{ $t('تحليل الصورة','Analyze Image') }}</span></button>
                                    <button id="change-image" type="button" class="btn-secondary">{{ $t('تغيير الصورة','Change Image') }}</button>
                                    <button id="remove-image" type="button"><i data-lucide="x"></i>{{ $t('إزالة','Remove') }}</button>
                                </div>
                            </div>
                        </div>
                        <div id="identify-loading" role="status" hidden>
                            <strong>{{ $t('جاري تحليل الصورة...', 'Analyzing image...') }}</strong>
                            <p>{{ $t('يرجى الانتظار أثناء معالجة طلب التعرف الذكي.', 'Please wait while we process your request.') }}</p>
                        </div>
                        <p id="identify-error" role="alert" hidden></p>
                        <p id="identify-guest" hidden>{{ $t('يمكنك معاينة الصورة قبل تسجيل الدخول. يتطلب التحليل حسابًا.', 'You can preview your photo as a guest. Sign in to analyze it.') }}
                            <a class="underline font-bold" href="{{ route('user.login') }}">{{ $t('تسجيل الدخول','Sign in') }}</a>
                        </p>
                    </form>
                    <aside class="id-guide">
                        <h3>{{ $t('اختيار صورة مناسبة','Choosing a photo') }}</h3>
                        @foreach([
                            ['focus',$t('اختر صورة موجودة يظهر فيها الكائن بوضوح.','Choose an existing photo with a clearly visible animal.')],
                            ['sun',$t('فضّل الضوء الطبيعي وتجنّب الصور الضبابية أو المعدّلة بشدة.','Prefer natural light. Avoid blur and heavy edits.')],
                            ['shield-check',$t('حافظ على مسافة آمنة. لا تقترب من الكائن أو تلمسه أو تمسكه أو تزعجه للتصوير.','Keep your distance. Never approach, touch, capture or disturb wildlife for a photo.')],
                            ['lock-keyhole',$t('تُرسل الصورة لخدمة التحليل. تجنّب صور الأشخاص والبيانات الشخصية.','The AI service receives your image. Avoid photos with people or personal details.')]
                        ] as [$icon,$tip])
                            <p><i data-lucide="{{ $icon }}"></i>{{ $tip }}</p>
                        @endforeach
                    </aside>
                </div>
            </div>
            <section id="identify-result" hidden aria-labelledby="result-heading">
                <h2 id="result-heading" tabindex="-1">{{ $t('نتيجة التعرف الذكي','Identification Result') }}</h2>
                <p id="result-status" role="status"></p>
                <div class="id-report">
                    <div class="id-panel">
                        <img id="result-image" alt="{{ $t('الصورة التي تم تحليلها','Analyzed image') }}">
                        <p id="possible-label">{{ $t('النوع المحتمل','Possible Identification') }}</p>
                        <h3 id="result-name" dir="auto"></h3>
                        <i id="result-scientific-name" dir="ltr"></i>
                        <p id="result-category" dir="auto"></p>
                        <p id="result-rank"></p>
                        <p id="result-uncertainty" dir="auto"></p>
                        <p id="result-verification-text"></p>
                    </div>
                    <div class="id-panel">
                        <section id="result-information">
                            <h3>{{ $t('ملاحظات الذكاء الاصطناعي','AI observations') }}</h3>
                            @foreach(['description'=>$t('الوصف','Description'),'characteristics'=>$t('الخصائص الظاهرة','Visible characteristics'),'habitat'=>$t('الموطن','Habitat'),'behavior'=>$t('السلوك','Behavior')] as $field=>$label)
                                <div data-information-card>
                                    <h4>{{ $label }}</h4>
                                    @if ($field === 'characteristics')
                                        <ul id="result-characteristics" dir="auto"></ul>
                                    @else
                                        <p id="result-{{ $field }}" dir="auto"></p>
                                    @endif
                                </div>
                            @endforeach
                        </section>
                        <section id="result-alternatives"><h3>{{ $t('احتمالات أخرى','Other possibilities') }}</h3><div id="alternatives-list"></div></section>
                        <p id="result-research"><span id="research-status"></span></p>
                        <section id="result-sources"><h3>{{ $t('المصادر','Sources') }}</h3><div id="sources-list"></div></section>
                        <div id="risk"><i data-lucide="shield-alert"></i><strong id="risk-label"></strong></div>
                        <p id="result-disclaimer" dir="auto"></p>
                    </div>
                </div>
                <div class="id-actions">
                    <a id="local-article-link" class="btn-primary" hidden></a>
                    <button id="analyze-again" type="button" class="btn-secondary"><i data-lucide="refresh-cw"></i>{{ $t('تحليل صورة أخرى','Analyze Another Image') }}</button>
                    <a href="{{ $encyclopedia }}">{{ $t('استكشف الموسوعة','Explore Encyclopedia') }}</a>
                    <a href="{{ route('user.reports.creature') }}">{{ $t('الإبلاغ عن مشاهدة','Report a Sighting') }}</a>
                </div>
            </section>
            <p class="id-note"><i data-lucide="shield-alert"></i>{{ $disclaimer }}</p>
        </section>
        <section class="id-section">
            <h2>{{ $t('كيف يعمل التعرف الذكي؟','How It Works') }}</h2>
            <div class="id-three">
                @foreach([
                    ['upload',$t('ارفع الصورة','Upload an Image'),$t('اختر صورة واضحة وراجعها قبل الإرسال.','Choose a clear photo and review it before sending.')],
                    ['scan-line',$t('التحليل الذكي','AI-Assisted Analysis'),$t('سجّل الدخول واضغط على زر تحليل الصورة.','Sign in and select Analyze Image.')],
                    ['book-open',$t('اكتشف النتيجة','Explore the Result'),$t('راجع الاحتمالات والمصادر وإرشادات السلامة.','Review possible matches, sources and safety guidance.')]
                ] as [$icon,$title,$text])
                    <article class="id-step">
                        <span><i data-lucide="{{ $icon }}"></i>0{{ $loop->iteration }}</span>
                        <h3>{{ $title }}</h3><p>{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </section>
        <section class="id-section">
            <h2>{{ $t('استكشف فئات الحياة البرية','Explore Wildlife Categories') }}</h2>
            <div class="id-three">
                @foreach([
                    ['snake',$t('الأفاعي','Snakes'),$t('تعرّف على أنماط الحراشف والألوان.','Explore scale patterns and colors.')],
                    ['scorpion',$t('العقارب','Scorpions'),$t('استكشف أشكال الكلّابات والذيل.','Explore differences in pincers and tails.')],
                    ['spider',$t('العناكب','Spiders'),$t('تعرّف على أشكال الجسم والموائل.','Discover body shapes and habitats.')]
                ] as [$slug,$title,$text])
                    <a class="id-wildlife" data-category="{{ $slug }}" href="{{ $encyclopedia }}">
                        <img src="{{ asset("assets/user/images/donations/$slug.jpg") }}" alt="" loading="lazy">
                        <h3>{{ $title }}</h3><p>{{ $text }}</p>
                        <span>{{ $t('استكشف الموسوعة','Explore Encyclopedia') }} <b aria-hidden="true">{{ $en ? '→' : '←' }}</b></span>
                    </a>
                @endforeach
            </div>
        </section>
        <section class="id-section id-faq">
            <h2>{{ $t('الأسئلة الشائعة','Frequently Asked Questions') }}</h2>
            <div>
                @foreach([
                    [$t('هل نتائج التعرّف دقيقة دائمًا؟','Are results always accurate?'), $t('قد يخطئ النموذج أو يعجز عن تحديد النوع. مطابقة الاسم العلمي لا تؤكد هوية الكائن في الصورة.', 'AI can be wrong or uncertain. A scientific name match does not confirm the animal’s identity.')],
                    [$t('ماذا أفعل إذا تعذّر التعرّف؟','What if identification fails?'),$t('جرّب صورة أخرى لديك أو استشر مختصًا. لا تقترب من الكائن للتصوير.','Try another existing image or ask a specialist. Never approach wildlife for a photo.')],
                    [$t('ما الفئات التي تركز عليها المنصة؟','Which animals does WildGuard focus on?'),$t('الأفاعي والعقارب والعناكب. قد لا تتوفر معلومات عن كل نوع.', 'Snakes, scorpions and spiders. Coverage varies by species.')],
                    [$t('ما الصيغ والأحجام المقبولة؟','Which files can I use?'),$formats.' '.$t('يجب ألا يقل أي بُعد عن 150 بكسل.','Each side must measure at least 150 pixels.')],
                    [$t('هل تغني النتيجة عن استشارة مختص أو طبيب؟','Can AI replace professional or medical advice?'),$disclaimer]
                ] as [$question,$answer])
                    <div class="id-question">
                        <h3><button type="button" aria-expanded="false" aria-controls="answer-{{ $loop->index }}">{{ $question }}<i data-lucide="chevron-down"></i></button></h3>
                        <div id="answer-{{ $loop->index }}" inert><p>{{ $answer }}</p></div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/user/identification.js')
@endpush
