@php
    $features = $admin ? [
        ['book-open', 'إدارة المحتوى', 'Content', 'نظّم الأنواع والمقالات العلمية.', 'Organize species and articles.'],
        ['clipboard-list', 'إدارة البلاغات', 'Reports', 'راجع بلاغات المشاهدة واللدغ.', 'Review sightings and bite reports.'],
        ['shopping-bag', 'إدارة المتجر', 'Store', 'تابع المنتجات والطلبات.', 'Manage products and orders.'],
        ['users', 'إدارة المستخدمين', 'Users', 'راجع حسابات المستخدمين.', 'Review user accounts.'],
    ] : [
        ['book-open', 'الموسوعة العلمية', 'Encyclopedia', 'معلومات علمية عن كائنات الأردن.', 'Learn about Jordan’s wildlife.'],
        ['scan-line', 'التعرف الذكي', 'AI identification', 'تعرّف على الكائنات باستخدام الذكاء الاصطناعي.', 'Explore AI-assisted identification.'],
        ['shield-check', 'إرشادات السلامة', 'Safety guides', 'معرفة طرق الوقاية والتصرف الآمن.', 'Learn how to stay safe.'],
        ['shopping-bag', 'متجر الحماية', 'Safety store', 'منتجات الوقاية والسلامة.', 'Explore protective equipment.'],
    ];
@endphp
<aside class="auth-showcase {{ $admin ? 'admin-showcase' : 'public-showcase' }}">
    <div class="showcase-brand" dir="ltr"><i data-lucide="shield-check"></i>WildGuard</div>
    <div class="showcase-copy">
        <h2>{{ $admin ? ($en ? 'Manage. Monitor.' : 'إدارة متكاملة.') : ($en ? 'Explore. Understand.' : 'اكتشف. تعرّف.') }}
            <em>{{ $admin ? ($en ? 'Protect.' : 'تجربة أكثر أمانًا.') : ($en ? 'Protect.' : 'احمِ.') }}</em></h2>
        <p>{{ $admin ? ($en ? 'Manage content, reports and services from the WildGuard dashboard.' : 'أدر المحتوى والبلاغات والخدمات من خلال لوحة تحكم WildGuard.') : ($en ? 'A complete platform combining scientific knowledge, technology, and wildlife safety.' : 'منصة متكاملة تجمع بين المعرفة العلمية والتكنولوجيا والسلامة في عالم الحياة البرية.') }}</p>
    </div>
    <ul class="showcase-features">
        @foreach ($features as [$icon, $arTitle, $enTitle, $arText, $enText])
            <li><i data-lucide="{{ $icon }}"></i><strong>{{ $en ? $enTitle : $arTitle }}</strong><span>{{ $en ? $enText : $arText }}</span></li>
        @endforeach
    </ul>
    <div class="showcase-devices" aria-hidden="true">
        <div class="device-laptop"></div>
        @unless($admin)<div class="device-phone"></div>@endunless
    </div>
</aside>
