@extends('user.store.layout', ['module'=>'index'])
@section('title','متجر الحماية')
@section('store')
<section class="st-hero"><div><h1>استعد للطبيعة بأمان</h1><p>أدوات ومعدات للوقاية والسلامة في المنزل والطبيعة.</p><a class="btn-accent" href="#catalog">تصفح المنتجات ↓</a></div><img src="{{ asset('storage/products/WG-002.webp') }}" alt="أحذية مقاومة للدغات الأفاعي"></section>
<div id="store-categories" class="st-controls" aria-label="تصنيفات المنتجات"></div>
<section id="featured" hidden><h2>منتجات مميزة</h2><div id="featured-list" class="st-grid"></div></section>
<section id="catalog"><h2>دليل المنتجات</h2>
<div class="st-catalog"><aside id="filter-slot"><form id="store-filter" class="st-panel st-stack">
<h3>تصفية المنتجات</h3><label>التصنيف<select name="category_slug"><option value="">كل التصنيفات</option></select></label>
<label>أقل سعر (د.أ)<input type="number" step="any" min="0" name="min_price"></label><label>أعلى سعر (د.أ)<input type="number" step="any" min="0" name="max_price"></label>
<label>التوفر<select name="in_stock"><option value="">الكل</option><option value="1">متوفر</option><option value="0">نفد المخزون</option></select></label>
<button class="btn-primary">تطبيق</button><button class="st-button" id="store-reset" type="button">مسح التصفية</button></form></aside>
<div class="st-stack"><div class="st-toolbar"><label>البحث<input id="store-search" type="search" maxlength="200" placeholder="ابحث عن منتج…"></label><label>الترتيب<select id="store-sort"><option value="latest">الأحدث</option><option value="price_asc">السعر: من الأقل</option><option value="price_desc">السعر: من الأعلى</option><option value="name_asc">الاسم</option></select></label><button id="open-filter" class="st-button">تصفية</button></div>
<p id="result-count" role="status"></p><div id="product-grid" class="st-grid"><div class="st-skeleton">جارٍ تحميل المنتجات…</div></div><nav id="pages" class="st-controls" aria-label="صفحات المنتجات"></nav></div></div></section>
<dialog id="mobile-filter" class="st-dialog" aria-label="تصفية المنتجات"><button class="st-button" id="close-filter">إغلاق</button></dialog>
@endsection
