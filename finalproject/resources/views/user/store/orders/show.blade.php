@extends('user.store.layout',['module'=>'order-details'])
@section('title','تفاصيل الطلب')
@section('crumb') / <a href="{{ route('user.store.orders.index') }}">طلباتي</a> / تفاصيل الطلب @endsection
@section('store')
<h1>تفاصيل الطلب</h1><div id="order-detail" class="st-panel st-stack" data-id="{{ $id }}">جارٍ تحميل الطلب…</div>
@endsection
