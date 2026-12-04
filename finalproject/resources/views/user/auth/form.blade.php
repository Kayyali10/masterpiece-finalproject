
<section class="flex min-h-[calc(100dvh-80px)] items-center py-12">
    <div class="site-container">
        <div class="mx-auto grid max-w-5xl overflow-hidden rounded-section border border-border bg-surface shadow-xl lg:grid-cols-2">

            <div class="p-6 sm:p-10 lg:p-12">
                <div class="mb-8">
                    <span class="mb-5 inline-flex size-14 items-center justify-center rounded-xl bg-accent-soft text-primary">
                        <i data-lucide="shield-check" class="size-8"></i>
                    </span>

                    <h1 class="text-3xl font-bold">
                        {{ $register ? 'انضم إلى WildGuard' : 'مرحبًا بعودتك' }}
                    </h1>

                    <p class="mt-3 text-sm text-muted">
                        {{ $register ? 'أنشئ حسابك وكن جزءًا من مجتمعنا.' : 'سجّل الدخول للاستفادة من خدمات المنصة.' }}
                    </p>
                </div>

                <div id="auth-error" role="alert"
                    class="mb-4 rounded-button bg-danger/10 p-3 text-sm text-danger" hidden>
                </div>

                <form id="auth-form" data-mode="{{ $register ? 'register' : 'login' }}" class="space-y-4">

                    @if($register)
                        <div>
                            <label for="name" class="form-label">الاسم الكامل</label>
                            <input id="name" name="name" class="form-input" type="text"
                                autocomplete="name" maxlength="255" required>
                        </div>
                    @endif

                    <div>
                        <label for="email" class="form-label">البريد الإلكتروني</label>
                        <input id="email" name="email" class="form-input" type="email"
                            dir="ltr" autocomplete="email" maxlength="255"
                            placeholder="example@email.com" required>
                    </div>

                    @if($register)
                        <div>
                            <label for="phone" class="form-label">رقم الهاتف (اختياري)</label>
                            <input id="phone" name="phone" class="form-input" type="tel"
                                dir="ltr" autocomplete="tel" maxlength="20">
                        </div>
                    @endif

                    <div>
                        <label for="password" class="form-label">كلمة المرور</label>
                        <input id="password" name="password" class="form-input" type="password"
                            dir="ltr" autocomplete="{{ $register ? 'new-password' : 'current-password' }}"
                            @if($register) minlength="8" @endif required>
                    </div>

                    @if($register)
                        <div>
                            <label for="password_confirmation" class="form-label">تأكيد كلمة المرور</label>
                            <input id="password_confirmation" name="password_confirmation"
                                class="form-input" type="password" dir="ltr"
                                autocomplete="new-password" minlength="8" required>
                        </div>
                    @endif

                    <label class="flex items-center gap-2 text-sm text-muted">
                        <input id="show-password" type="checkbox" class="accent-primary">
                        إظهار كلمة المرور
                    </label>

                    <button id="auth-submit" type="submit" class="btn-primary w-full">
                        {{ $register ? 'إنشاء حساب' : 'تسجيل الدخول' }}
                    </button>
                </form>

                <div class="my-6 flex items-center gap-4 text-sm text-muted">
                    <span class="h-px flex-1 bg-border"></span>
                    أو
                    <span class="h-px flex-1 bg-border"></span>
                </div>

                <a href="{{ url('/auth/google/redirect') }}" class="btn w-full border border-border hover:bg-surface-hover">
                    <svg viewBox="0 0 48 48" class="size-5" aria-hidden="true">
                        <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.7-.4-4H24v7.6h11a9.4 9.4 0 0 1-4.1 6.2v5h6.6c3.9-3.6 6.1-8.7 6.1-14.8z"/>
                        <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.6-5c-1.8 1.2-4.2 1.9-6.9 1.9-5.3 0-9.8-3.6-11.4-8.4H5.8v5.2A20 20 0 0 0 24 44z"/>
                        <path fill="#FBBC05" d="M12.6 27.6a12 12 0 0 1 0-7.2v-5.2H5.8a20 20 0 0 0 0 17.6l6.8-5.2z"/>
                        <path fill="#EA4335" d="M24 12c3 0 5.6 1 7.7 3l5.8-5.8A19.4 19.4 0 0 0 24 4 20 20 0 0 0 5.8 15.2l6.8 5.2C14.2 15.6 18.7 12 24 12z"/>
                    </svg>
                    المتابعة باستخدام Google
                </a>

                <p class="mt-6 text-center text-sm text-muted">
                    {{ $register ? 'لديك حساب بالفعل؟' : 'ليس لديك حساب؟' }}
                    <a href="{{ route($register ? 'user.login' : 'user.register') }}"
                        class="font-bold text-secondary hover:underline">
                        {{ $register ? 'تسجيل الدخول' : 'إنشاء حساب' }}
                    </a>
                </p>
            </div>

            <div class="relative hidden min-h-full flex-col justify-end bg-[#063B30] p-12 text-white lg:flex">
                <span class="mb-4 font-english text-2xl font-bold text-[#19D39A]">WildGuard</span>
                <h2 class="text-4xl font-bold leading-relaxed text-white">
                    معرفة أكثر،<br>حياة أكثر أمانًا.
                </h2>
                <p class="mt-5 leading-relaxed text-[#DFF9F0]">
                    انضم إلينا في رحلة اكتشاف الحياة البرية ونشر الوعي بالوقاية والسلامة في الأردن.
                </p>
            </div>

        </div>
    </div>
</section>
