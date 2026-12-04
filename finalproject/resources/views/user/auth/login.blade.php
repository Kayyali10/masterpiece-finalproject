@extends('user.layouts.app')

@section('title', 'تسجيل الدخول')

@section('content')
    @include('user.auth.form', ['register' => false])
@endsection

@push('scripts')
    @vite('resources/js/user/auth.js')
@endpush