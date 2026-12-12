@php($en = app()->getLocale() === 'en')
<footer class="site-footer">
    <div class="site-container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="{{ route('user.home') }}" class="brand-link"><i data-lucide="shield-check"></i><span>WildGuard</span></a>
                <p>{{ $en ? 'Wildlife education and public safety in Jordan through science and technology.' : 'منصة رقمية لتعزيز الوعي بالحياة البرية في الأردن ونشر ثقافة الوقاية والسلامة باستخدام المعرفة والتكنولوجيا.' }}</p>
                <span><i data-lucide="map-pin"></i>{{ $en ? 'Hashemite Kingdom of Jordan' : 'المملكة الأردنية الهاشمية' }}</span>
            </div>
            <nav aria-label="{{ $en ? 'Explore' : 'استكشف' }}">
                <h2 class="footer-title">{{ $en ? 'Explore' : 'استكشف' }}</h2>
                <div class="footer-links">
                    <a href="{{ route('user.encyclopedia.index') }}">{{ $en ? 'Encyclopedia' : 'الموسوعة العلمية' }}</a>
                    <a href="{{ route('user.identification.index') }}">{{ $en ? 'AI identification' : 'التعرف الذكي' }}</a>
                    <a href="{{ route('user.reports.index') }}">{{ $en ? 'Reports' : 'البلاغات' }}</a>
                    <a href="{{ route('user.home') }}#discover">{{ $en ? 'Wildlife facts' : 'حقائق الحياة البرية' }}</a>
                </div>
            </nav>
            <nav aria-label="{{ $en ? 'Services' : 'الخدمات' }}">
                <h2 class="footer-title">{{ $en ? 'Services' : 'الخدمات' }}</h2>
                <div class="footer-links">
                    <a href="{{ route('user.store.index') }}">{{ $en ? 'Safety store' : 'متجر الحماية' }}</a>
                    <a href="{{ route('user.donations.index') }}">{{ $en ? 'Donations' : 'التبرعات' }}</a>
                    <a href="{{ route('user.home') }}#support">{{ $en ? 'Support the initiative' : 'ادعم المبادرة' }}</a>
                </div>
            </nav>
            <nav aria-label="{{ $en ? 'About WildGuard' : 'عن WildGuard' }}">
                <h2 class="footer-title">{{ $en ? 'About WildGuard' : 'عن WildGuard' }}</h2>
                <div class="footer-links">
                    <a href="{{ route('user.home') }}">{{ $en ? 'Home' : 'الرئيسية' }}</a>
                    <a href="{{ route('user.home') }}#about">{{ $en ? 'About us' : 'من نحن' }}</a>
                    <a href="{{ route('user.home') }}#faq">{{ $en ? 'FAQ' : 'الأسئلة الشائعة' }}</a>
                    <a href="{{ route('user.home') }}#contact">{{ $en ? 'Contact' : 'تواصل معنا' }}</a>
                </div>
            </nav>
        </div>
        <div class="footer-bottom"><span>© {{ date('Y') }} WildGuard. {{ $en ? 'All rights reserved.' : 'جميع الحقوق محفوظة.' }}</span><span>{{ $en ? 'Made in Jordan' : 'صُنع في الأردن' }}</span></div>
    </div>
</footer>
