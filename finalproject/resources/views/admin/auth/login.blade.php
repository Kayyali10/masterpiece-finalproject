@extends('auth.layout', ['themeKey' => 'admin_theme', 'authEntry' => 'resources/js/admin/auth.js'])
@section('title', 'تسجيل دخول الإدارة')
@section('content')
    <h1 id="auth-title">تسجيل دخول الإدارة</h1>
    <p class="auth-intro">سجّل دخولك للوصول إلى لوحة إدارة <bdi>WildGuard</bdi>.</p>
    <div id="error-message" role="alert" class="auth-error" style="display:none"></div>
    <form id="login-form">
        <div>
            <label for="email">البريد الإلكتروني</label>
            <input id="email" name="email" type="email" dir="ltr" autocomplete="username" placeholder="example@email.com" required>
        </div>
        @include('auth.password', ['field' => 'password', 'label' => 'كلمة المرور', 'newPassword' => false])
        <button class="auth-primary" type="submit" id="login-button">تسجيل الدخول</button>
    </form>
@endsection
