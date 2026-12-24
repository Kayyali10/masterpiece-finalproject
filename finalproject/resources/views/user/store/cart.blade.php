@extends('user.layouts.app')
@php($en = app()->getLocale() === 'en')
@section('title', $en ? 'Shopping Cart' : 'سلة التسوق')
@section('content')
<div id="cart-page" class="st-page">
    <header class="wc-cover"><div class="site-container">
        <nav><a href="{{ route('user.store.index') }}">{{ $en ? 'Store' : 'المتجر' }}</a> / <span>{{ $en ? 'Shopping Cart' : 'سلة التسوق' }}</span></nav>
        <h1><i data-lucide="shopping-cart"></i>{{ $en ? 'Shopping Cart' : 'سلة التسوق' }}</h1>
        <p>{{ $en ? 'Review your items and continue to checkout with ease.' : 'راجع منتجاتك وأكمل طلبك بكل سهولة.' }}</p>
    </div></header>
    <div class="site-container">
        @include('user.store.partials.progress', ['current' => 'cart'])
        <div id="wc-status" role="status" aria-live="polite"></div>
        <div id="store-cart-page" aria-busy="true">
            <p role="status">{{ $en ? 'Loading cart…' : 'جارٍ تحميل السلة…' }}</p>
            <div class="wc-workspace" aria-hidden="true">
                <div class="wc-loading-items">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="wc-skeleton"><span></span><div><b></b><b></b><b></b></div></div>
                    @endfor
                </div>
                <div class="wc-loading"></div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('styles')
    @vite('resources/js/user/store/cart.js')
@endpush
