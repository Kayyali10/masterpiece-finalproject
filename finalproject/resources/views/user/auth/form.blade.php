@php($en = request()->cookie('user_locale') === 'en')
<h1 id="auth-title">{{ $register ? ($en ? 'Join WildGuard' : 'ابدأ رحلتك مع WildGuard') : ($en ? 'Welcome back' : 'مرحبًا بعودتك') }}</h1>
<p class="auth-intro">{{ $register ? ($en ? 'Create your account to explore Jordan’s wildlife.' : 'أنشئ حسابك واستكشف عالم الحياة البرية بطريقة أكثر معرفة وأمانًا.') : ($en ? 'Sign in to continue your journey with WildGuard.' : 'سجّل الدخول إلى حسابك لمتابعة رحلتك مع WildGuard.') }}</p>
<a href="{{ url('/auth/google/redirect') }}" class="auth-google">
    <svg viewBox="0 0 48 48" width="18" height="18" aria-hidden="true">
                        <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.7-.4-4H24v7.6h11a9.4 9.4 0 0 1-4.1 6.2v5h6.6c3.9-3.6 6.1-8.7 6.1-14.8z"/>
                        <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.6-5c-1.8 1.2-4.2 1.9-6.9 1.9-5.3 0-9.8-3.6-11.4-8.4H5.8v5.2A20 20 0 0 0 24 44z"/>
                        <path fill="#FBBC05" d="M12.6 27.6a12 12 0 0 1 0-7.2v-5.2H5.8a20 20 0 0 0 0 17.6l6.8-5.2z"/>
                        <path fill="#EA4335" d="M24 12c3 0 5.6 1 7.7 3l5.8-5.8A19.4 19.4 0 0 0 24 4 20 20 0 0 0 5.8 15.2l6.8 5.2C14.2 15.6 18.7 12 24 12z"/>
                    </svg>
    {{ $en ? 'Continue with Google' : 'المتابعة باستخدام Google' }}
</a>
<div class="auth-divider">{{ $en ? 'or' : 'أو' }}</div>
<div id="auth-error" role="alert" class="auth-error" hidden></div>
<form id="auth-form" data-mode="{{ $register ? 'register' : 'login' }}">
    @if($register)
        <div>
            <label for="name">{{ $en ? 'Full name' : 'الاسم الكامل' }}</label>
            <div class="auth-field"><i data-lucide="user-round"></i><input id="name" name="name" type="text" autocomplete="name" maxlength="255" required></div>
        </div>
    @endif
    <div>
        <label for="email">{{ $en ? 'Email address' : 'البريد الإلكتروني' }}</label>
        <div class="auth-field"><i data-lucide="mail"></i><input id="email" name="email" type="email" dir="ltr" autocomplete="email" maxlength="255" placeholder="example@email.com" required></div>
    </div>
    @if($register)
        <div>
            <label for="phone">{{ $en ? 'Phone number (optional)' : 'رقم الهاتف (اختياري)' }}</label>
            <div class="auth-field"><i data-lucide="phone"></i><input id="phone" name="phone" type="tel" dir="ltr" autocomplete="tel" maxlength="20"></div>
        </div>
    @endif
    @include('auth.password', ['field' => 'password', 'label' => $en ? 'Password' : 'كلمة المرور', 'newPassword' => $register])
    @if($register)
        @include('auth.password', ['field' => 'password_confirmation', 'label' => $en ? 'Confirm password' : 'تأكيد كلمة المرور', 'newPassword' => true])
    @endif
    <button id="auth-submit" type="submit" class="auth-primary">{{ $register ? ($en ? 'Create account' : 'إنشاء حساب') : ($en ? 'Sign in' : 'تسجيل الدخول') }}</button>
</form>
<p class="auth-footer">
    {{ $register ? ($en ? 'Already have an account?' : 'لديك حساب بالفعل؟') : ($en ? 'New to WildGuard?' : 'ليس لديك حساب؟') }}
    <a href="{{ route($register ? 'user.login' : 'user.register') }}">{{ $register ? ($en ? 'Sign in' : 'سجّل دخولك') : ($en ? 'Create an account' : 'أنشئ حسابًا جديدًا') }}</a>
</p>
