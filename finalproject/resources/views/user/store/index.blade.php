@extends('user.layouts.app')
@php
    $en = app()->getLocale() === 'en';
    $benefits = $en ? [
        ['package-search', 'Product details', 'Explore before you choose'],
        ['badge-check', 'Stock availability', 'Check before ordering'],
        ['wallet', 'Prices in JOD', 'View your cart total'],
        ['headset', 'Need help?', 'Contact WildGuard'],
    ] : [
        ['package-search', 'تفاصيل المنتجات', 'تعرّف على المعدات قبل الشراء'],
        ['badge-check', 'توفر المنتجات', 'تحقق من المخزون قبل الطلب'],
        ['wallet', 'الأسعار بالدينار', 'راجع المجموع في السلة'],
        ['headset', 'تحتاج مساعدة؟', 'تواصل مع فريق WildGuard'],
    ];
@endphp
@section('title', $en ? 'Safety Store' : 'متجر الحماية')
@section('description', $en ? 'Discover field safety and outdoor equipment.' : 'اكتشف معدات الاستكشاف والسلامة الميدانية.')
@section('content')
<div id="shop" class="st-page">
    <section class="shop-hero" aria-labelledby="shop-name">
        <picture>
            <source media="(max-width: 720px)" srcset="{{ asset('assets/user/images/store/valley-960.webp') }}">
            <img width="1920" height="640" fetchpriority="high" src="{{ asset('assets/user/images/store/valley-1920.webp') }}" alt="">
        </picture>
        <span class="shop-leaves" aria-hidden="true"></span>
        <div class="site-container">
            <div class="shop-intro">
                <span class="shop-kicker"><i data-lucide="shopping-bag"></i> WILDGUARD STORE</span>
                <h1 id="shop-name"><span>{{ $en ? 'Prepare for Adventure.' : 'استعد للمغامرة.' }}</span>
                    <span>{{ $en ? 'Explore with Confidence.' : 'واستكشف بثقة.' }}</span></h1>
                <p>{{ $en ? 'Discover outdoor exploration and field safety equipment for your next experience in nature.' : 'اكتشف معدات الاستكشاف والسلامة الميدانية واستعد لتجربتك القادمة في الطبيعة.' }}</p>
                <div class="shop-actions">
                    <a href="#catalog"><i data-lucide="shopping-cart"></i>{{ $en ? 'Shop Now' : 'تسوق الآن' }}</a>
                    <a href="#categories">{{ $en ? 'Explore Categories' : 'استكشف التصنيفات' }}<i data-lucide="arrow-left"></i></a>
                </div>
            </div>
        </div>
    </section>
    <div class="site-container">
        <ul class="shop-benefits">
            @foreach ($benefits as [$icon, $title, $note])
                <li data-enter><i data-lucide="{{ $icon }}"></i>
                    <div><strong>{{ $title }}</strong>
                        @if ($loop->last)
                            <a href="{{ route('user.home') }}#contact">{{ $note }}</a>
                        @else
                            <span>{{ $note }}</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <section id="categories" tabindex="-1">
            <div class="shop-heading" data-enter>
                <div><span class="shop-kicker"><i data-lucide="layers"></i>{{ $en ? 'Categories' : 'تصفح التصنيفات' }}</span>
                    <h2>{{ $en ? 'Explore Products by Category' : 'اكتشف منتجاتنا حسب المجال' }}</h2></div>
                <button type="button" id="shop-all">{{ $en ? 'All products' : 'عرض جميع المنتجات' }}<i data-lucide="arrow-left"></i></button>
            </div>
            <div id="store-categories"></div>
        </section>
        <section id="featured" hidden>
            <div class="shop-heading" data-enter>
                <div><span class="shop-kicker"><i data-lucide="star"></i>{{ $en ? 'Featured products' : 'منتجات مميزة' }}</span>
                    <h2>{{ $en ? 'Discover WildGuard Essentials' : 'منتجات مختارة من WildGuard' }}</h2></div>
            </div>
            <div id="featured-list" class="st-grid"></div>
        </section>
        <section class="shop-banner" data-enter>
            <img src="{{ asset('assets/user/images/reports/first-aid.webp') }}" alt="" loading="lazy" width="780" height="440">
            <div><h2><i data-lucide="shield-check"></i>{{ $en ? 'Field Safety Equipment' : 'معدات للسلامة الميدانية' }}</h2>
                <p>{{ $en ? 'Prepare for your next adventure and explore available outdoor and safety equipment.' : 'استعد لرحلتك القادمة واكتشف معدات الاستكشاف والسلامة المتاحة.' }}</p></div>
            <a href="#catalog" id="shop-equipment">{{ $en ? 'Explore Equipment' : 'استكشف المعدات' }}<i data-lucide="arrow-left"></i></a>
        </section>
        <section id="catalog" tabindex="-1" aria-labelledby="catalog-title">
            <div class="catalog-cover">
                <div>
                    <span class="catalog-breadcrumb"><a href="{{ route('user.store.index') }}">{{ $en ? 'Store' : 'المتجر' }}</a> <span aria-hidden="true">/</span> {{ $en ? 'All Products' : 'جميع المنتجات' }}</span>
                    <h2 id="catalog-title">{{ $en ? 'All Products' : 'جميع المنتجات' }}</h2>
                    <p>{{ $en ? 'Discover equipment for exploration and field safety.' : 'اكتشف معدات الاستكشاف والسلامة الميدانية واختر ما يناسب احتياجاتك.' }}</p>
                </div>
                <div class="catalog-cover-icon" aria-hidden="true"><i data-lucide="shopping-bag"></i></div>
            </div>
            <div class="st-catalog catalog-workspace">
                <aside id="filter-slot">
                    <form id="store-filter" class="st-panel st-stack" aria-labelledby="catalog-filter-title">
                        <div class="catalog-filter-heading">
                            <h3 id="catalog-filter-title"><i data-lucide="sliders-horizontal"></i>{{ $en ? 'Filter Products' : 'تصفية المنتجات' }}</h3>
                            <button class="catalog-icon-button" id="close-filter" type="button" aria-label="{{ $en ? 'Close filters' : 'إغلاق الفلاتر' }}"><i data-lucide="x"></i></button>
                        </div>
                        <details class="catalog-group" open>
                            <summary><i data-lucide="layers"></i>{{ $en ? 'Category' : 'التصنيف' }}<i data-lucide="chevron-down"></i></summary>
                            <div class="catalog-group-body">
                                <label for="catalog-category" class="sr-only">{{ $en ? 'Category' : 'التصنيف' }}</label>
                                <select id="catalog-category" name="category_slug"><option value="">{{ $en ? 'All categories' : 'كل التصنيفات' }}</option></select>
                                <p id="catalog-category-error" role="status" hidden></p>
                            </div>
                        </details>
                        <details class="catalog-group" open>
                            <summary><i data-lucide="wallet"></i>{{ $en ? 'Price range' : 'نطاق السعر' }}<i data-lucide="chevron-down"></i></summary>
                            <div class="catalog-group-body catalog-price">
                                <label>{{ $en ? 'Min' : 'من' }} (JOD)<input type="number" inputmode="decimal" step="any" min="0" name="min_price" placeholder="0" dir="ltr"></label>
                                <label>{{ $en ? 'Max' : 'إلى' }} (JOD)<input type="number" inputmode="decimal" step="any" min="0" name="max_price" placeholder="—" dir="ltr"></label>
                            </div>
                        </details>
                        <details class="catalog-group" open>
                            <summary><i data-lucide="package-check"></i>{{ $en ? 'Availability' : 'التوفر' }}<i data-lucide="chevron-down"></i></summary>
                            <div class="catalog-group-body">
                                <label for="catalog-stock" class="sr-only">{{ $en ? 'Availability' : 'التوفر' }}</label>
                                <select id="catalog-stock" name="in_stock">
                                    <option value="">{{ $en ? 'All products' : 'جميع المنتجات' }}</option>
                                    <option value="1">{{ $en ? 'In stock' : 'متوفر' }}</option>
                                    <option value="0">{{ $en ? 'Out of stock' : 'نفد المخزون' }}</option>
                                </select>
                            </div>
                        </details>
                        <div class="catalog-filter-actions">
                            <button type="submit" class="btn-primary"><i data-lucide="check"></i>{{ $en ? 'Apply filters' : 'تطبيق الفلاتر' }}</button>
                            <button class="st-button" id="store-reset" type="button"><i data-lucide="refresh-cw"></i>{{ $en ? 'Reset Filters' : 'إعادة ضبط الفلاتر' }}</button>
                        </div>
                    </form>
                </aside>
                <div class="st-stack catalog-results">
                    <div class="catalog-controls">
                        <div class="st-toolbar">
                            <label class="catalog-search"><span>{{ $en ? 'Search' : 'البحث' }}</span>
                                <span class="catalog-input"><i data-lucide="search"></i><input id="store-search" type="search" maxlength="200" placeholder="{{ $en ? 'Search for a product...' : 'ابحث عن منتج...' }}"></span>
                            </label>
                            <label class="catalog-sort">{{ $en ? 'Sort by' : 'الترتيب' }}<select id="store-sort">
                                <option value="latest">{{ $en ? 'Newest products' : 'الأحدث' }}</option>
                                <option value="oldest">{{ $en ? 'Oldest products' : 'الأقدم' }}</option>
                                <option value="price_asc">{{ $en ? 'Price: low to high' : 'السعر: من الأقل' }}</option>
                                <option value="price_desc">{{ $en ? 'Price: high to low' : 'السعر: من الأعلى' }}</option>
                                <option value="name_asc">{{ $en ? 'Name: A–Z' : 'الاسم: تصاعدي' }}</option>
                                <option value="name_desc">{{ $en ? 'Name: Z–A' : 'الاسم: تنازلي' }}</option>
                            </select></label>
                            <button id="open-filter" type="button" class="st-button" aria-haspopup="dialog" aria-controls="mobile-filter"><i data-lucide="sliders-horizontal"></i>{{ $en ? 'Filters' : 'الفلاتر' }}<span id="catalog-filter-count" hidden></span></button>
                        </div>
                        <div class="catalog-results-bar">
                            <p id="result-count" role="status" aria-live="polite" aria-atomic="true">{{ $en ? 'Loading products…' : 'جارٍ تحميل المنتجات…' }}</p>
                            <div class="catalog-view" role="group" aria-label="{{ $en ? 'Product view' : 'طريقة العرض' }}">
                                <button type="button" data-view="grid" aria-pressed="true" aria-label="{{ $en ? 'Grid view' : 'عرض الشبكة' }}" aria-controls="product-grid"><i data-lucide="grid-2-x2"></i></button>
                                <button type="button" data-view="list" aria-pressed="false" aria-label="{{ $en ? 'List view' : 'عرض القائمة' }}" aria-controls="product-grid"><i data-lucide="list"></i></button>
                            </div>
                        </div>
                        <div id="catalog-active" class="catalog-active" aria-label="{{ $en ? 'Active filters' : 'الفلاتر النشطة' }}" hidden></div>
                    </div>
                    <div id="product-grid" class="st-grid" data-view="grid" aria-busy="true">
                        @for ($i = 0; $i < 6; $i++)
                            <div class="catalog-skeleton st-card" aria-hidden="true"><div></div><span></span><span></span><span></span></div>
                        @endfor
                    </div>
                    <div class="catalog-paging" id="catalog-paging" hidden>
                        <p id="catalog-page-range"></p>
                        <nav id="pages" class="st-controls" aria-label="{{ $en ? 'Product pages' : 'صفحات المنتجات' }}"></nav>
                    </div>
                </div>
            </div>
            <dialog id="mobile-filter" class="st-dialog" aria-labelledby="catalog-filter-title"></dialog>
        </section>
        <section class="shop-guide" data-enter>
            <img src="{{ asset('assets/user/images/reports/field-observer.webp') }}" alt="" loading="lazy" width="780" height="440">
            <div>
                <span class="shop-kicker"><i data-lucide="book-open"></i>{{ $en ? 'KNOW BEFORE YOU GO' : 'معرفة قبل الانطلاق' }}</span>
                <h2>{{ $en ? 'Stay Safe in Nature' : 'نصائح السلامة في الطبيعة' }}</h2>
                <p>{{ $en ? 'Explore safety guidance and responsible wildlife awareness before your next outdoor adventure.' : 'تعرّف على إرشادات السلامة والتعامل المسؤول مع الكائنات البرية قبل رحلتك القادمة.' }}</p>
                <a href="{{ route('user.encyclopedia.index') }}">{{ $en ? 'Explore the Encyclopedia' : 'استكشف الموسوعة العلمية' }}<i data-lucide="arrow-left"></i></a>
            </div>
        </section>
    </div>
</div>
@endsection
@push('styles')
    @vite('resources/js/user/store/index.js')
@endpush
