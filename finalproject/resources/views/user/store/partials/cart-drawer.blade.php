@php($englishDrawer = request()->routeIs('user.store.index', 'user.store.show', 'user.store.cart', 'user.store.checkout', 'user.store.orders.show') && app()->getLocale() === 'en')
<dialog id="store-cart-drawer" class="st-drawer" aria-labelledby="store-drawer-title">
    <div class="st-drawer-inner st-stack"><div class="st-bar"><h2 id="store-drawer-title">{{ $englishDrawer ? 'Shopping cart' : 'سلة التسوق' }}</h2><button id="store-close" class="st-button" type="button">{{ $englishDrawer ? 'Close' : 'إغلاق' }}</button></div>
    <div id="store-drawer-body" class="st-stack">{{ $englishDrawer ? 'Loading cart…' : 'جارٍ تحميل السلة…' }}</div><p id="drawer-feedback" role="status"></p></div>
</dialog>
<div id="store-feedback" role="status" aria-live="polite"></div>
