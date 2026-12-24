@extends('user.layouts.app')
@php($en = app()->getLocale() === 'en')
@section('title', $en ? 'Product Details' : 'تفاصيل المنتج')
@section('content')
<div id="product-page" class="st-page">
    <div class="site-container">
        <nav class="pd-crumb" aria-label="{{ $en ? 'Breadcrumb' : 'مسار التنقل' }}">
            <a href="{{ route('user.store.index') }}"><i data-lucide="shopping-bag" aria-hidden="true"></i>{{ $en ? 'Store' : 'المتجر' }}</a>
            <span aria-hidden="true">/</span>
            <span id="pd-crumb-product" aria-current="page">{{ $en ? 'Product Details' : 'تفاصيل المنتج' }}</span>
        </nav>
        <p id="pd-loading-status" class="sr-only" role="status">{{ $en ? 'Loading product…' : 'جارٍ تحميل المنتج…' }}</p>
        <article id="product-detail" class="pd-showcase" data-slug="{{ $slug }}" aria-busy="true" style="min-height: clamp(400px, 46vw, 680px)">
            <div class="pd-skeleton pd-skeleton-panel" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
            <div class="pd-skeleton pd-skeleton-image" aria-hidden="true"></div>
        </article>
        <div id="pd-information-skeleton" class="pd-skeleton pd-info-skeleton" aria-hidden="true" style="min-height: 245px"><span></span><span></span><span></span></div>
        <section id="product-information" class="pd-information" aria-labelledby="pd-information-title" hidden>
            <h2 id="pd-information-title">{{ $en ? 'Product Information' : 'معلومات المنتج' }}</h2>
            <div id="pd-information-body"></div>
        </section>
        <section id="related" class="pd-related" aria-labelledby="pd-related-title" hidden>
            <div class="pd-section-heading" data-enter>
                <div><span class="pd-eyebrow"><i data-lucide="layers" aria-hidden="true"></i>{{ $en ? 'Discover more' : 'اكتشف المزيد' }}</span>
                    <h2 id="pd-related-title">{{ $en ? 'Products from the Same Category' : 'منتجات من نفس التصنيف' }}</h2></div>
                <a id="pd-related-link" class="pd-back" href="{{ route('user.store.index') }}">{{ $en ? 'View category' : 'عرض التصنيف' }}<i data-lucide="arrow-left" aria-hidden="true"></i></a>
            </div>
            <div id="related-grid" class="st-grid"></div>
        </section>
        <div class="pd-footer-link">
            <a href="{{ route('user.store.index') }}" class="st-button pd-back"><i data-lucide="arrow-left" aria-hidden="true"></i>{{ $en ? 'Back to Store' : 'العودة إلى المتجر' }}</a>
        </div>
    </div>
    <dialog id="pd-image-viewer" class="st-dialog pd-viewer" aria-labelledby="pd-viewer-title">
        <div class="pd-viewer-heading">
            <h2 id="pd-viewer-title">{{ $en ? 'Product Image' : 'صورة المنتج' }}</h2>
            <button type="button" class="pd-icon-button" id="pd-viewer-close" aria-label="{{ $en ? 'Close image viewer' : 'إغلاق عارض الصورة' }}"><i data-lucide="x" aria-hidden="true"></i></button>
        </div>
        <div id="pd-viewer-photo"></div>
    </dialog>
</div>
@endsection
@push('styles')
    @vite('resources/js/user/store/show.js')
@endpush
