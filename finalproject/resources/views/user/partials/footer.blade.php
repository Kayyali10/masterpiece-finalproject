
<footer class="site-footer">
    <div class="site-container">
        <div class="grid gap-10 py-16 sm:grid-cols-2 lg:grid-cols-4">

            <!-- Brand -->
            <div>
                <a href="{{ route('user.home') }}" class="flex items-center gap-2">
                    <i data-lucide="shield-check" class="size-9 text-[#19D39A]"></i>
                    <span class="font-english text-2xl font-bold text-white">
                        WildGuard
                    </span>
                </a>

                <p class="mt-5 text-sm leading-loose text-[#A3BFAE]">
                    منصة رقمية لتعزيز الوعي بالحياة البرية في الأردن،
                    ونشر ثقافة الوقاية والسلامة باستخدام المعرفة والتكنولوجيا.
                </p>

                <div class="mt-5 flex items-center gap-2 text-sm text-[#A3BFAE]">
                    <i data-lucide="map-pin" class="size-4 text-[#19D39A]"></i>
                    المملكة الأردنية الهاشمية
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h3 class="footer-title">روابط سريعة</h3>

                <div class="footer-links">
                    <a href="{{ route('user.home') }}">الرئيسية</a>
                    <a href="{{ route('user.encyclopedia.index') }}">الموسوعة العلمية</a>
                    <a href="{{ route('user.home') }}#about">من نحن</a>
                    <a href="{{ route('user.home') }}#discover">حقائق الحياة البرية</a>
                    <a href="{{ route('user.home') }}#faq">الأسئلة الشائعة</a>
                </div>
            </div>

            <!-- Services -->
            <div>
                <h3 class="footer-title">خدماتنا</h3>

                <div class="footer-links">
                    <a href="{{ route('user.identification.index') }}">التعرف الذكي</a>
                    <a href="{{ route('user.home') }}#services">الإبلاغ عن كائن</a>
                    <a href="{{ route('user.home') }}#services">الإبلاغ عن لدغة</a>
                    <a href="{{ route('user.home') }}#products">متجر الحماية</a>
                    <a href="{{ route('user.home') }}#safety">دليل السلامة</a>
                </div>
            </div>

            <!-- Contact -->
            <div>
                <h3 class="footer-title">كن جزءًا من مجتمعنا</h3>

                <p class="text-sm leading-loose text-[#A3BFAE]">
                    ساهم معنا في نشر المعرفة وتعزيز ثقافة التعايش الآمن مع الطبيعة.
                </p>

                <a href="{{ route('user.home') }}#contact"
                    class="btn-accent mt-5 w-full sm:w-auto">
                    <i data-lucide="mail" class="size-4"></i>
                    تواصل معنا
                </a>

                <a href="{{ route('user.home') }}#support"
                    class="mt-5 flex items-center gap-2 text-sm text-[#19D39A]">
                    <i data-lucide="hand-heart" class="size-4"></i>
                    ادعم المبادرة
                </a>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <p>
                © {{ date('Y') }} WildGuard. جميع الحقوق محفوظة.
            </p>

            <p class="flex items-center gap-2">
                صُنع في الأردن
                <i data-lucide="heart" class="size-4 text-[#19D39A]"></i>
            </p>
        </div>
    </div>
</footer>
