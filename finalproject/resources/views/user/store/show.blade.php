@extends('user.store.layout', ['module'=>'show'])
@section('title','تفاصيل المنتج')
@section('crumb',' / تفاصيل المنتج')
@section('store')
<div id="product-detail" class="st-detail st-panel" data-slug="{{ $slug }}"><p class="st-skeleton">جارٍ تحميل المنتج…</p></div>
<section hidden id="related"><h2>منتجات ذات صلة</h2><div id="related-grid" class="st-grid"></div></section>
@endsection
