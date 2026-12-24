@extends('user.layouts.app')
@php
    $en = app()->getLocale() === 'en';
@endphp
@section('title', $en ? 'Profile Overview' : 'الملف الشخصي')
@section('content')
<section id="profile-page">
<header class="pf-cover"><div class="site-container">
<nav id="pf-breadcrumb">{{ $en ? 'My Account / Profile' : 'حسابي / الملف الشخصي' }}</nav>
<h1><i data-lucide="user-round"></i><span id="pf-page-title">{{ $en ? 'Profile Overview' : 'الملف الشخصي' }}</span></h1>
<p id="pf-page-description">{{ $en ? 'Your account information and activity in one place.' : 'معلومات حسابك ونشاطك في مكان واحد.' }}</p>
</div></header>
<div class="site-container pf-layout">
@include('user.partials.account-nav')
<div class="pf-main">
<div class="pf-loading"><p id="profile-loading" role="status">{{ $en ? 'Loading your account…' : 'جارٍ تحميل معلومات الحساب…' }}</p><button id="profile-retry" type="button" class="btn-primary" hidden>{{ $en ? 'Try again' : 'إعادة المحاولة' }}</button></div>
<div id="pf-overview" hidden>
<section class="pf-welcome">
    <span class="pf-user-icon"><i data-lucide="user-round"></i></span>
    <div><h2>{{ $en ? 'Welcome back,' : 'مرحبًا بك،' }} <span id="profile-name"></span></h2><p>{{ $en ? 'Welcome to your WildGuard workspace.' : 'يسعدنا وجودك في WildGuard.' }}</p><span id="pf-joined" hidden></span></div>
</section>
<section aria-labelledby="pf-quick-title">
<h2 id="pf-quick-title" class="pf-section-title">{{ $en ? 'Quick Access' : 'الوصول السريع' }}</h2>
<div class="pf-quick">
@foreach([
    ['package',$en?'My Orders':'طلباتي',route('user.store.orders.index')],
    ['clipboard-list',$en?'My Reports':'بلاغاتي',route('user.reports.history')],
    ['bell',$en?'Notifications':'الإشعارات',route('user.notifications')],
    ['pencil',$en?'Edit Profile':'تعديل الملف','#personal']
] as [$icon,$label,$url])
<a href="{{ $url }}"><i data-lucide="{{ $icon }}"></i><strong>{{ $label }}</strong><i data-lucide="arrow-left"></i></a>
@endforeach
</div></section>
<section aria-labelledby="pf-activity-title">
<h2 id="pf-activity-title" class="pf-section-title">{{ $en ? 'Activity Overview' : 'ملخص النشاط' }}</h2>
<div class="pf-stats">
@foreach([
    ['orders','package',$en?'My Orders':'طلباتي',route('user.store.orders.index')],
    ['reports','clipboard-list',$en?'My Reports':'بلاغاتي',route('user.reports.history')],
    ['unread','bell',$en?'Unread notifications':'إشعارات غير مقروءة',route('user.notifications')]
] as [$key,$icon,$label,$url])
<a href="{{ $url }}"><i data-lucide="{{ $icon }}"></i><div><span>{{ $label }}</span><strong id="pf-count-{{ $key }}">—</strong></div></a>
@endforeach
</div>
<p id="pf-stats-error" role="status" hidden></p><button type="button" class="pf-text-button" id="pf-stats-retry" hidden>{{ $en ? 'Refresh activity counts' : 'تحديث أعداد النشاط' }}</button>
</section>
<div class="pf-info-grid">
<section class="pf-panel"><h2><i data-lucide="user-round"></i>{{ $en ? 'Personal Information' : 'معلوماتي الشخصية' }}</h2>
<dl>
@foreach(['name'=>$en?'Full name':'الاسم الكامل','email'=>$en?'Email address':'البريد الإلكتروني','phone'=>$en?'Phone number':'رقم الهاتف'] as $key=>$label)
<div><dt>{{ $label }}</dt><dd id="pf-info-{{ $key }}" @if($key !== 'name') dir="ltr" @endif>—</dd></div>
@endforeach
</dl><a href="#personal" class="pf-panel-action"><i data-lucide="pencil"></i>{{ $en ? 'Edit Information' : 'تعديل المعلومات' }}</a></section>
<section class="pf-panel"><h2><i data-lucide="shield-check"></i>{{ $en ? 'Account Security' : 'أمان الحساب' }}</h2>
<div class="pf-security-row"><i data-lucide="mail-check"></i><div><strong>{{ $en ? 'Email verification' : 'التحقق من البريد الإلكتروني' }}</strong><p id="pf-verified">—</p></div></div>
<div class="pf-security-row"><i data-lucide="lock-keyhole"></i><div><strong>{{ $en ? 'Password' : 'كلمة المرور' }}</strong><p>{{ $en ? 'Manage your password using account security.' : 'إدارة كلمة المرور من أمان الحساب.' }}</p></div></div>
<a href="#security" class="pf-panel-action"><i data-lucide="shield-check"></i>{{ $en ? 'Account Security' : 'أمان الحساب' }}</a></section>
</div>
</div>
@include('user.partials.profile-editor')
</div>
</div></section>
@endsection
