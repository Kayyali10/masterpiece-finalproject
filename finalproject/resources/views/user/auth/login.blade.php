@extends('auth.layout', ['themeKey' => 'user_theme', 'authEntry' => 'resources/js/user/auth.js'])
@section('title', 'تسجيل الدخول')
@section('content')
    @include('user.auth.form', ['register' => false])
@endsection
