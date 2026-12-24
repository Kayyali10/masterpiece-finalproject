@extends('user.layouts.app')
@php
    $en = app()->getLocale() === 'en';
@endphp
@section('title', $en ? 'Notifications' : 'الإشعارات')
@section('content')
<section id="notification-page" class="pf-is-editing">
<header class="pf-cover"><div class="site-container">
<nav>{{ $en ? 'My Account / Notifications' : 'حسابي / الإشعارات' }}</nav>
<h1><i data-lucide="bell"></i>{{ $en ? 'Notifications' : 'الإشعارات' }}</h1>
<p>{{ $en ? 'Follow the updates and messages related to your account.' : 'تابع التحديثات والرسائل المتعلقة بحسابك.' }}</p>
</div></header>
<div class="site-container pf-layout">
@include('user.partials.account-nav')
<div class="nt-workspace">
<header class="nt-heading"><h2>{{ $en ? 'Your Notifications' : 'إشعاراتك' }}</h2><span id="page-unread" aria-live="polite">—</span></header>
<section class="nt-toolbar" aria-label="{{ $en ? 'Notification management' : 'إدارة الإشعارات' }}">
<div class="nt-filters">
<label class="nt-search"><span class="sr-only">{{ $en ? 'Search all your notifications' : 'ابحث في جميع إشعاراتك' }}</span><i data-lucide="search"></i><input id="notification-search" type="search" maxlength="255" placeholder="{{ $en ? 'Search your notifications…' : 'ابحث في إشعاراتك…' }}"></label>
<label><span class="sr-only">{{ $en ? 'Notification type' : 'نوع الإشعار' }}</span><select id="notification-type">
@foreach([''=>$en?'All types':'جميع الأنواع','order'=>$en?'Orders':'الطلبات','creature_report'=>$en?'Wildlife reports':'بلاغات المشاهدة','bite_report'=>$en?'Bite and sting reports':'بلاغات اللدغ واللسع','system'=>$en?'System':'النظام','donation'=>$en?'Donations':'التبرعات','contact_message'=>$en?'Contact messages':'رسائل الاتصال','new_user'=>$en?'New accounts':'الحسابات الجديدة'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
</select></label>
<label><span class="sr-only">{{ $en ? 'Read state' : 'حالة القراءة' }}</span><select id="notification-filter"><option value="all">{{ $en ? 'All notifications' : 'جميع الإشعارات' }}</option><option value="unread">{{ $en ? 'Unread' : 'غير المقروءة' }}</option><option value="read">{{ $en ? 'Read' : 'المقروءة' }}</option></select></label>
</div>
<div class="nt-tools"><label class="nt-select"><input type="checkbox" id="nt-select-page"><span>{{ $en ? 'Select this page' : 'تحديد هذه الصفحة' }}</span></label><span id="nt-selection-count"></span><button type="button" id="nt-reset" class="nt-button"><i data-lucide="rotate-ccw"></i>{{ $en ? 'Reset filters' : 'إعادة ضبط التصفية' }}</button></div>
<div class="nt-actions">
<button type="button" class="nt-button" id="nt-read-selected" disabled><i data-lucide="check-check"></i>{{ $en ? 'Read selected' : 'قراءة المحدد' }}</button>
<button type="button" class="nt-button nt-danger" id="nt-dismiss-selected" disabled aria-describedby="nt-dismiss-help"><i data-lucide="trash-2"></i>{{ $en ? 'Dismiss selected' : 'حذف المحدد' }}</button>
<button type="button" data-read-all class="nt-button">{{ $en ? 'Read all account notifications' : 'قراءة كل إشعارات الحساب' }}</button>
<button type="button" data-clear-read class="nt-button nt-danger">{{ $en ? 'Dismiss all read' : 'حذف جميع المقروءة' }}</button>
</div>
<p id="nt-dismiss-help" class="nt-help">{{ $en ? 'Only read notifications can be dismissed. Selection applies to this page only.' : 'الحذف متاح للإشعارات المقروءة فقط. التحديد يقتصر على هذه الصفحة.' }}</p>
</section>
<p id="nt-status" role="status" tabindex="-1"></p>
<div id="notification-list" aria-busy="true"></div>
<section id="nt-state" hidden class="nt-state" aria-live="polite"><i data-lucide="bell"></i><h3 id="nt-state-title"></h3><p id="nt-state-copy"></p><button type="button" id="nt-retry" class="btn-primary" hidden>{{ $en ? 'Try again' : 'إعادة المحاولة' }}</button></section>
<nav id="notification-pages" hidden aria-label="{{ $en ? 'Notification pages' : 'صفحات الإشعارات' }}"><button type="button" id="previous-page" class="nt-button">{{ $en ? 'Previous' : 'السابق' }}</button><span id="page-number"></span><button type="button" id="next-page" class="nt-button">{{ $en ? 'Next' : 'التالي' }}</button></nav>
<p id="nt-range" class="nt-help" aria-live="polite"></p>
</div></div></section>
@endsection
