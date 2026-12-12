@extends('auth.layout', ['themeKey' => 'user_theme', 'authEntry' => 'resources/js/user/auth.js'])
@push('auth-meta')<meta name="referrer" content="no-referrer">@endpush
@section('title', 'WildGuard')
@section('content')
    @php($en = request()->cookie('user_locale') === 'en')
    <h1 id="auth-title">{{ $en ? 'Google sign-in' : 'تسجيل الدخول عبر Google' }}</h1>
    <p id="callback-message" role="status">{{ $en ? 'Completing sign-in…' : 'جارٍ إكمال تسجيل الدخول…' }}</p>
    <script>
        try {
            sessionStorage.setItem('user_token', {{ \Illuminate\Support\Js::from($token) }});
            sessionStorage.setItem('user_data', JSON.stringify({{ \Illuminate\Support\Js::from($user) }}));
            window.location.replace({{ \Illuminate\Support\Js::from(route('user.home')) }});
        } catch {
            document.getElementById('callback-message').textContent =
                {{ \Illuminate\Support\Js::from($en ? 'Unable to save sign-in information in this browser.' : 'تعذر حفظ بيانات تسجيل الدخول في المتصفح.') }};
        }
    </script>
@endsection
