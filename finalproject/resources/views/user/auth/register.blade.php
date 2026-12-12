@extends('auth.layout', ['themeKey' => 'user_theme', 'authEntry' => 'resources/js/user/auth.js'])
@section('title', request()->cookie('user_locale') === 'en' ? 'Create account' : 'إنشاء حساب')
@section('card-class', 'auth-register')
@section('content')
    @include('user.auth.form', ['register' => true])
@endsection
