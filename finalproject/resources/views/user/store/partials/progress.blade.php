@php($en = app()->getLocale() === 'en')
<ol class="wc-progress" aria-label="{{ $en ? 'Order progress' : 'مراحل الطلب' }}">
    <li @if(($current ?? 'cart') === 'cart') aria-current="step" @endif class="{{ ($current ?? 'cart') === 'checkout' ? 'wc-step-complete' : '' }}"><i data-lucide="shopping-cart"></i>{{ $en ? 'Shopping Cart' : 'سلة التسوق' }}</li>
    <li @if(($current ?? 'cart') === 'checkout') aria-current="step" @endif><i data-lucide="truck"></i>{{ $en ? 'Checkout' : 'إتمام الطلب' }}</li>
    <li><i data-lucide="credit-card"></i>{{ $en ? 'Payment' : 'الدفع' }}</li>
</ol>

