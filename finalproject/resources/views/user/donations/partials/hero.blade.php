<section class="donation-hero"
         aria-labelledby="donation-hero-title">

    {{-- Background Image --}}
    <div class="donation-hero-background"
         aria-hidden="true">

        <img
            src="{{ asset('assets/user/images/donations/hero.png') }}"
            alt=""
            width="1728"
            height="884"
            fetchpriority="high"
            decoding="async"
        >

    </div>

    {{-- Background Overlay --}}
    <div class="donation-hero-overlay"
         aria-hidden="true">
    </div>

    {{-- Decorative Elements --}}
    <div class="donation-hero-decoration"
         aria-hidden="true">

        <span class="donation-leaf donation-leaf-1">
            <i data-lucide="leaf"></i>
        </span>

        <span class="donation-leaf donation-leaf-2">
            <i data-lucide="leaf"></i>
        </span>

        <span class="donation-leaf donation-leaf-3">
            <i data-lucide="leaf"></i>
        </span>

    </div>

    {{-- Hero Content --}}
    <div class="site-container donation-hero-container">

        <div class="donation-hero-content">

            {{-- Eyebrow --}}
            <div class="donation-hero-eyebrow">

                <i data-lucide="heart-pulse"
                   class="size-7">
                </i>

                <span>
                    لأن كل حياة تستحق فرصة
                </span>

            </div>

            {{-- Main Title --}}
            <h1 id="donation-hero-title"
                class="donation-hero-title">

                تبرعك اليوم قد ينقذ

                <span>حياة</span>

                غدًا

            </h1>

            {{-- Description --}}
            <p class="donation-hero-description">

                ساهم معنا في دعم توفير الأمصال المضادة
                للسموم للمصابين بلدغات الأفاعي ولسعات
                العقارب ولدغات العناكب في الأردن،
                والمساعدة في تحسين فرص حصول المصابين
                على العلاج المناسب في الوقت المناسب.

            </p>

            {{-- Actions --}}
            <div class="donation-hero-actions">

                <a href="#donation-form"
                   class="btn-accent donation-hero-button">

                    <i data-lucide="hand-heart"
                       class="size-5">
                    </i>

                    <span>
                        ساهم في إنقاذ حياة
                    </span>

                    <i data-lucide="arrow-left"
                       class="size-5">
                    </i>

                </a>

                <a href="{{ route('user.donations.history') }}"
                   class="donation-history-link">

                    <i data-lucide="history"
                       class="size-5">
                    </i>

                    تبرعاتي

                </a>

            </div>

        </div>

    </div>

</section>

{{-- Mission Summary --}}
<div class="site-container donation-mission-wrapper">

    <section class="donation-mission"
             aria-label="أهداف مبادرة التبرعات">

        {{-- Antivenom Support --}}
        <article class="donation-mission-item">

            <div class="donation-mission-icon">
                <i data-lucide="syringe"></i>
            </div>

            <div>

                <h2>دعم توفير الأمصال</h2>

                <p>
                    المساهمة في توفير الأمصال المناسبة
                    لعلاج التسمم الناتج عن اللدغات واللسعات.
                </p>

            </div>

        </article>

        {{-- Patient Support --}}
        <article class="donation-mission-item">

            <div class="donation-mission-icon">
                <i data-lucide="heart-pulse"></i>
            </div>

            <div>

                <h2>مساندة المصابين</h2>

                <p>
                    دعم المصابين الذين تستدعي حالاتهم
                    الحصول على العلاج المضاد للسموم.
                </p>

            </div>

        </article>

        {{-- Medical Care --}}
        <article class="donation-mission-item">

            <div class="donation-mission-icon">
                <i data-lucide="hospital"></i>
            </div>

            <div>

                <h2>دعم الوصول للعلاج</h2>

                <p>
                    المساهمة في تحسين فرص حصول المصابين
                    على الرعاية الطبية المناسبة.
                </p>

            </div>

        </article>

    </section>

</div>