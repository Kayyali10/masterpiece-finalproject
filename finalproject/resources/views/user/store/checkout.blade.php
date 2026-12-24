@extends('user.layouts.app')
@php($en = app()->getLocale() === 'en')
@section('title', $en ? 'Checkout' : 'إتمام الطلب')
@section('content')
<div id="checkout-page" class="st-page">
<header class="wc-cover"><div class="site-container">
    <nav><a href="{{ route('user.store.index') }}">{{ $en ? 'Store' : 'المتجر' }}</a> / {{ $en ? 'Checkout' : 'إتمام الطلب' }}</nav>
    <h1><i data-lucide="credit-card"></i>{{ $en ? 'Checkout' : 'إتمام الطلب' }}</h1>
    <p>{{ $en ? 'Complete your details and choose your payment method.' : 'أكمل بياناتك واختر طريقة الدفع.' }}</p>
</div></header>
<div class="site-container">
@include('user.store.partials.progress', ['current' => 'checkout'])
<div class="co-workspace">
<form id="checkout-form">
    <section class="co-panel">
        <h2><i data-lucide="user-round"></i>{{ $en ? 'Recipient Information' : 'معلومات المستلم' }}</h2>
        <div class="co-fields">
            <label>{{ $en ? 'Full name' : 'الاسم الكامل' }}<input name="recipient_name" autocomplete="name" maxlength="255" required aria-describedby="co-error-recipient_name"><small id="co-error-recipient_name" role="alert"></small></label>
            <label>{{ $en ? 'Phone number' : 'رقم الهاتف' }}<input name="phone" dir="ltr" type="tel" autocomplete="tel" pattern="[+]?[0-9]{8,15}" maxlength="20" required aria-describedby="co-error-phone"><small id="co-error-phone" role="alert"></small></label>
        </div>
        <h3><i data-lucide="map-pin"></i>{{ $en ? 'Delivery Address' : 'عنوان التوصيل' }}</h3>
        <div id="address-list" class="st-stack">{{ $en ? 'Loading addresses…' : 'جارٍ تحميل العناوين…' }}</div>
        <small id="co-error-address_id" role="alert"></small>
        <button id="add-address" type="button" class="st-button"><i data-lucide="plus"></i>{{ $en ? 'Add address' : 'إضافة عنوان' }}</button>
    </section>
    <section class="co-panel">
        <h2><i data-lucide="wallet"></i>{{ $en ? 'Payment Method' : 'طريقة الدفع' }}</h2>
        <div class="co-methods">
            @if(app(\App\Services\Payments\StripeService::class)->storeAvailable())
            <label class="co-method"><input type="radio" name="payment_method" value="online_payment">
                <i data-lucide="credit-card"></i><span><strong>{{ $en ? 'Credit / Debit Card' : 'الدفع بالبطاقة البنكية' }}</strong><small>{{ $en ? 'Pay using your credit or debit card.' : 'ادفع باستخدام بطاقتك البنكية.' }}</small></span>
            </label>
            @endif
            <label class="co-method"><input type="radio" name="payment_method" value="cash_on_delivery" checked>
                <i data-lucide="package"></i><span><strong>{{ $en ? 'Cash on Delivery' : 'الدفع عند الاستلام' }}</strong><small>{{ $en ? 'Pay when you receive your order.' : 'ادفع عند استلام طلبك.' }}</small></span>
            </label>
        </div>
        <p id="co-payment-note" class="co-note" role="status"></p>
        <label class="co-notes">{{ $en ? 'Order notes (optional)' : 'ملاحظات الطلب (اختياري)' }}<textarea name="notes" maxlength="2000" rows="2" aria-describedby="co-error-notes"></textarea><small id="co-error-notes" role="alert"></small></label>
        <p id="checkout-error" role="alert" tabindex="-1"></p>
        <button id="place-order" type="submit" class="btn-primary" disabled>{{ $en ? 'Confirm Order' : 'تأكيد الطلب' }}</button>
        <a class="co-orders-link" href="{{ route('user.store.orders.index') }}">{{ $en ? 'View My Orders' : 'عرض طلباتي' }}</a>
    </section>
</form>
<aside id="checkout-summary" aria-live="polite">{{ $en ? 'Loading order summary…' : 'جارٍ تحميل ملخص الطلب…' }}</aside>
</div>
@include('user.store.partials.address-modal')
</div>
</div>
@endsection
@push('styles')
    @vite('resources/js/user/store/checkout.js')
@endpush
