@extends('user.store.layout', ['module'=>'checkout'])
@section('title','إتمام الطلب')
@section('crumb',' / إتمام الطلب')
@section('store')
<h1>إتمام الطلب</h1>
<div class="st-checkout">
<form id="checkout-form" class="st-panel st-stack">
<h2>معلومات المستلم</h2><label>اسم المستلم<input name="recipient_name" autocomplete="name" maxlength="255" required></label>
<label>رقم الهاتف<input name="phone" dir="ltr" type="tel" autocomplete="tel" pattern="[+]?[0-9]{8,15}" maxlength="20" required></label>
<h2>عنوان التوصيل</h2><div id="address-list" class="st-stack">جارٍ تحميل العناوين…</div>
<button id="add-address" type="button" class="st-button">إضافة عنوان</button>
<h2>طريقة الدفع</h2><label><input type="radio" name="payment_method" value="cash_on_delivery" checked> الدفع عند الاستلام</label>
@if(app(\App\Services\Payments\StripeService::class)->storeAvailable())
<label><input type="radio" name="payment_method" value="online_payment"> الدفع الإلكتروني عبر البطاقة</label>
<p>ادفع باستخدام بطاقتك بشكل آمن عبر Stripe.</p>
@endif
<label>ملاحظات الطلب (اختياري)<textarea name="notes" maxlength="2000"></textarea></label>
<p id="checkout-error" role="alert"></p><button id="place-order" type="submit" class="btn-primary" disabled>مراجعة وتأكيد الطلب</button>
<a href="{{ route('user.store.orders.index') }}">عرض طلباتي</a>
</form><aside id="checkout-summary" class="st-stack">جارٍ تحميل ملخص الطلب…</aside></div>
@include('user.store.partials.address-modal')
@endsection
