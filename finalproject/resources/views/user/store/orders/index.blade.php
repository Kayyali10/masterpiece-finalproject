@extends('user.store.layout',['module'=>'orders'])
@section('title','طلباتي')
@section('crumb',' / طلباتي')
@section('store')
<h1>طلباتي</h1><label>حالة الطلب<select id="order-filter"><option value="">جميع الحالات</option></select></label>
<div id="orders-list" class="st-stack"><p class="st-skeleton">جارٍ تحميل الطلبات…</p></div><nav id="pages" class="st-controls" aria-label="صفحات الطلبات"></nav>
@endsection
