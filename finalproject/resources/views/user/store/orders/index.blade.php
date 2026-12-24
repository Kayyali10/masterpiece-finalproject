@extends('user.layouts.app')
@php($en = app()->getLocale() === 'en')
@section('title', $en ? 'My Orders' : 'طلباتي')
@section('content')
<div id="orders-page" class="st-page orders-page">
<header class="or-cover"><div class="site-container">
<nav><a href="{{ route('user.store.index') }}">{{ $en ? 'Store' : 'المتجر' }}</a> / {{ $en ? 'My Orders' : 'طلباتي' }}</nav>
<h1><i data-lucide="package"></i>{{ $en ? 'My Orders' : 'طلباتي' }}</h1>
<p>{{ $en ? 'View your orders, current status and purchase details.' : 'تابع حالة طلباتك السابقة وتفاصيلها بسهولة.' }}</p>
</div></header>
<div class="site-container or-dashboard">
<aside class="or-account">
    <div class="or-account-heading"><i data-lucide="user-round"></i><strong>{{ $en ? 'My Account' : 'حسابي' }}</strong></div>
    <nav aria-label="{{ $en ? 'Account navigation' : 'التنقل في الحساب' }}">
        <a href="{{ route('user.profile') }}"><i data-lucide="user-round"></i>{{ $en ? 'Profile' : 'الملف الشخصي' }}</a>
        <a href="{{ route('user.store.orders.index') }}" aria-current="page"><i data-lucide="package"></i>{{ $en ? 'My Orders' : 'طلباتي' }}</a>
        <a href="{{ route('user.notifications') }}"><i data-lucide="bell"></i>{{ $en ? 'Notifications' : 'الإشعارات' }}</a>
        <a href="{{ route('user.store.index') }}"><i data-lucide="shopping-bag"></i>{{ $en ? 'Continue Shopping' : 'متابعة التسوق' }}</a>
    </nav>
</aside>
<section class="or-main" aria-label="{{ $en ? 'Order history' : 'سجل الطلبات' }}">
    <div class="or-toolbar">
        <label>{{ $en ? 'Order status' : 'حالة الطلب' }}<select id="order-filter"><option value="">{{ $en ? 'All statuses' : 'جميع الحالات' }}</option></select></label>
        <p id="orders-count" role="status" aria-live="polite"></p>
    </div>
    <div id="orders-list" class="or-list" aria-busy="true"><div class="or-skeleton" aria-hidden="true"></div><div class="or-skeleton" aria-hidden="true"></div><div class="or-skeleton" aria-hidden="true"></div></div>
    <nav id="pages" class="st-controls or-pages" aria-label="{{ $en ? 'Order pages' : 'صفحات الطلبات' }}"></nav>
</section>
</div></div>
@endsection
@push('styles')
    @vite('resources/js/user/store/orders.js')
@endpush
