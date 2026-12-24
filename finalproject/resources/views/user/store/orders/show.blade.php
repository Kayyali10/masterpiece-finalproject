@extends('user.layouts.app')
@php($en = app()->getLocale() === 'en')
@section('title', $en ? 'Order Details' : 'تفاصيل الطلب')
@section('content')
<div id="payment-page" class="st-page orders-page">
<header class="or-cover"><div class="site-container">
<nav><a href="{{ route('user.store.index') }}">{{ $en ? 'Store' : 'المتجر' }}</a> / <a href="{{ route('user.store.orders.index') }}">{{ $en ? 'My Orders' : 'طلباتي' }}</a> / {{ $en ? 'Order Details' : 'تفاصيل الطلب' }}</nav>
<h1><i data-lucide="clipboard-list"></i>{{ $en ? 'Order Details' : 'تفاصيل الطلب' }}</h1>
<p>{{ $en ? 'Your order information, payment status and delivery details.' : 'معلومات طلبك وحالة الدفع وتفاصيل التوصيل.' }}</p>
</div></header>
<div class="site-container or-detail-container">
<div id="order-detail" data-id="{{ $id }}" aria-busy="true"><div class="or-skeleton"></div><div class="or-skeleton"></div></div>
</div></div>
@endsection
@push('styles')
    @vite('resources/js/user/store/order-details.js')
@endpush
