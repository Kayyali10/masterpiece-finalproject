@extends('user.layouts.app')

@section('title', 'إنشاء حساب')

@section('content')
    @include('user.auth.form', ['register' => true])
@endsection

@push('scripts')
    @vite('resources/js/user/auth.js')
@endpush