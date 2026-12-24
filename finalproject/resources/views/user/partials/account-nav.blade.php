@php($en = app()->getLocale() === 'en')
<aside class="pf-sidebar">
    <div class="pf-account-title"><span class="pf-user-icon"><i data-lucide="user-round"></i></span><div><strong id="pf-sidebar-name">{{ $en ? 'My Account' : 'حسابي' }}</strong><small>{{ $en ? 'WildGuard member' : 'عضو في WildGuard' }}</small></div></div>
    <button type="button" id="pf-nav-toggle" aria-expanded="false" aria-controls="pf-account-links">{{ $en ? 'Account navigation' : 'التنقل في الحساب' }}<i data-lucide="chevron-down"></i></button>
    <nav id="pf-account-links" aria-label="{{ $en ? 'Account navigation' : 'التنقل في الحساب' }}">
        @foreach([
            ['overview','house',$en?'Profile Overview':'ملخص الحساب',route('user.profile').'#overview'],
            ['personal','pencil',$en?'Edit Profile':'تعديل الملف الشخصي',route('user.profile').'#personal'],
            ['settings','settings',$en?'Account Settings':'إعدادات الحساب',route('user.profile').'#settings'],
            ['security','shield-check',$en?'Account Security':'أمان الحساب',route('user.profile').'#security'],
            ['orders','package',$en?'My Orders':'طلباتي',route('user.store.orders.index')],
            ['reports','clipboard-list',$en?'My Reports':'بلاغاتي',route('user.reports.history')],
            ['notifications','bell',$en?'Notifications':'الإشعارات',route('user.notifications')],
            ['support','headset',$en?'Contact & Support':'الدعم والمساعدة',route('user.home').'#contact']
        ] as [$key,$icon,$label,$url])
            <a href="{{ $url }}" data-account-section="{{ $key }}"><i data-lucide="{{ $icon }}"></i>{{ $label }}@if($key === 'notifications')<span class="pf-nav-count" data-account-unread hidden></span>@endif</a>
        @endforeach
        <button type="button" id="pf-logout"><i data-lucide="log-out"></i>{{ $en ? 'Sign out' : 'تسجيل الخروج' }}</button>
    </nav>
</aside>
