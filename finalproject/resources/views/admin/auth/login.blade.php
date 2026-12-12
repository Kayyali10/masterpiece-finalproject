@extends('auth.layout', ['themeKey' => 'admin_theme', 'authEntry' => 'resources/js/admin/auth.js'])
@section('title', request()->cookie('user_locale') === 'en' ? 'Admin Login' : 'تسجيل دخول الإدارة')
@section('content')
@php($en = request()->cookie('user_locale') === 'en')

    <h1 id="auth-title">{{ $en ? 'Admin Login' : 'تسجيل دخول الإدارة' }}</h1>
    <p class="auth-intro">{{ $en ? 'Sign in to the WildGuard administration dashboard.' : 'سجّل دخولك للوصول إلى لوحة إدارة WildGuard.' }}</p>
    <div id="error-message" role="alert" class="auth-error" style="display:none"></div>
    <form id="login-form">
        <div>
            <label for="email">{{ $en ? 'Email address' : 'البريد الإلكتروني' }}</label>
            <div class="auth-field"><i data-lucide="mail"></i><input id="email" name="email" type="email" dir="ltr" autocomplete="username" placeholder="example@email.com" required></div>
        </div>
        @include('auth.password', ['field' => 'password', 'label' => $en ? 'Password' : 'كلمة المرور', 'newPassword' => false])
        <button class="auth-primary" type="submit" id="login-button">{{ $en ? 'Sign in' : 'تسجيل الدخول' }}</button>
    </form>
@endsection
