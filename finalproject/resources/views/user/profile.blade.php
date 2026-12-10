@extends('user.layouts.app')
@section('title', 'الملف الشخصي')
@section('content')
<section id="profile-page" class="site-container py-10" dir="rtl">
    <header class="mb-6 flex items-center gap-4">
        <span class="account-avatar"><i data-lucide="user-round"></i></span>
        <div><h1 class="text-3xl font-bold">الملف الشخصي</h1><p id="profile-name" class="text-muted"></p></div>
    </header>
    <p id="profile-loading" role="status">جارٍ تحميل معلومات الحساب…</p>
    <button id="profile-retry" class="btn-primary" type="button" hidden>إعادة المحاولة</button>
    <div class="grid gap-5 md:grid-cols-2">
        @foreach(['personal' => 'المعلومات الشخصية', 'security' => 'أمان الحساب'] as $section => $title)
            <form id="{{ $section }}" class="rounded-card border border-border bg-surface p-6" method="post">
                <fieldset disabled class="grid gap-4">
                    <legend class="mb-4 text-xl font-bold">{{ $title }}</legend>
                    @php
                        $fields = $section === 'personal'
                            ? [['name','الاسم الكامل','text','name'], ['email','البريد الإلكتروني','email','email'], ['phone','رقم الهاتف','tel','tel']]
                            : [['current_password','كلمة المرور الحالية','password','current-password'], ['password','كلمة المرور الجديدة','password','new-password'], ['password_confirmation','تأكيد كلمة المرور الجديدة','password','new-password']];
                    @endphp
                    @foreach($fields as [$field, $label, $type, $autocomplete])
                        <label class="grid gap-1">{{ $label }}
                            <input name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
                                class="form-input read-only:text-muted"
                                @readonly($field === 'email') @required(!in_array($field, ['email','phone']))
                                @if($field === 'name') maxlength="255" @elseif($field === 'phone') maxlength="20" @endif
                                @if($autocomplete === 'new-password') minlength="8" @endif
                                aria-describedby="{{ $field }}-error">
                            <small id="{{ $field }}-error" class="text-danger"></small>
                        </label>
                    @endforeach
                    <button class="btn-primary" type="submit">{{ $section === 'personal' ? 'حفظ التغييرات' : 'تغيير كلمة المرور' }}</button>
                </fieldset>
                <p role="status" class="mt-3"></p>
            </form>
        @endforeach
    </div>
    <nav aria-label="نشاط الحساب" class="mt-6 flex flex-wrap gap-3">
        @foreach(['user.store.orders.index'=>'طلباتي','user.donations.history'=>'تبرعاتي','user.reports.history'=>'بلاغاتي','user.notifications'=>'الإشعارات'] as $route => $label)
            <a class="rounded-card border border-border bg-surface px-5 py-3 hover:bg-surface-hover" href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
    </nav>
</section>
@endsection
