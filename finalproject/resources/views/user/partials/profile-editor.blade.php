<section id="pf-editor" hidden>
    <a href="#overview" class="pf-back"><i data-lucide="arrow-left"></i>{{ $en ? 'Back to Overview' : 'العودة إلى ملخص الحساب' }}</a>
    <div class="pf-tabs" role="tablist" aria-label="{{ $en ? 'Profile settings' : 'إعدادات الملف الشخصي' }}">
        @foreach(['personal'=>['user-round',$en?'Personal Information':'المعلومات الشخصية'],'settings'=>['settings',$en?'Account Settings':'إعدادات الحساب'],'security'=>['lock-keyhole',$en?'Change Password':'تغيير كلمة المرور']] as $key=>[$icon,$label])
            <button type="button" role="tab" id="pf-tab-{{ $key }}" data-profile-tab="{{ $key }}" aria-controls="{{ $key }}" aria-selected="false" tabindex="-1"><i data-lucide="{{ $icon }}"></i>{{ $label }}</button>
        @endforeach
    </div>
    @foreach(['personal'=>$en?'Personal Information':'المعلومات الشخصية','security'=>$en?'Change Password':'تغيير كلمة المرور'] as $section=>$title)
        <form id="{{ $section }}" class="pf-form" method="post" novalidate role="tabpanel" aria-labelledby="pf-tab-{{ $section }}" hidden>
            <fieldset disabled>
                <legend><i data-lucide="{{ $section === 'personal' ? 'user-round' : 'lock-keyhole' }}"></i>{{ $title }}</legend>
                <p class="pf-form-intro">{{ $section === 'personal' ? ($en ? 'Keep your name and contact details up to date.' : 'حدّث اسمك وبيانات التواصل الخاصة بك.') : ($en ? 'Changing your password signs you out. Sign in again with your new password.' : 'سيتم تسجيل خروجك بعد تغيير كلمة المرور. سجّل الدخول مجددًا بكلمة المرور الجديدة.') }}</p>
                <div class="pf-fields">
                    @php
                        $fields = $section === 'personal'
                            ? [['name',$en?'Full name':'الاسم الكامل','text','name','user-round'],['email',$en?'Email address':'البريد الإلكتروني','email','email','mail'],['phone',$en?'Phone number (optional)':'رقم الهاتف (اختياري)','tel','tel','phone']]
                            : [['current_password',$en?'Current password':'كلمة المرور الحالية','password','current-password','lock-keyhole'],['password',$en?'New password':'كلمة المرور الجديدة','password','new-password','lock-keyhole'],['password_confirmation',$en?'Confirm new password':'تأكيد كلمة المرور الجديدة','password','new-password','lock-keyhole']];
                    @endphp
                    @foreach($fields as [$field,$label,$type,$autocomplete,$icon])
                        <div class="pf-field">
                            <label for="pf-input-{{ $field }}">{{ $label }} @if(!in_array($field,['email','phone']))<span class="pf-required" aria-hidden="true">*</span>@endif</label>
                            <div class="pf-input-wrap">
                                <i data-lucide="{{ $icon }}"></i>
                                <input id="pf-input-{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" class="form-input"
                                    @readonly($field === 'email') @required(!in_array($field,['email','phone']))
                                    @if($field === 'name') maxlength="255" @elseif($field === 'phone') maxlength="20" dir="ltr" @elseif($field === 'email') dir="ltr" @endif
                                    @if($autocomplete === 'new-password') minlength="8" @endif
                                    aria-describedby="{{ $field }}-error{{ $field === 'email' ? ' pf-email-help' : ($field === 'password' ? ' pf-password-help' : '') }}">
                                @if($type === 'password')
                                    <button type="button" class="pf-visibility" data-password-toggle="{{ $field }}" aria-controls="pf-input-{{ $field }}" aria-label="{{ $en ? 'Show '.$label : 'إظهار '.$label }}" aria-pressed="false"><i data-lucide="eye"></i><i data-lucide="eye-off" hidden></i></button>
                                @endif
                            </div>
                            @if($field === 'email')<p id="pf-email-help" class="pf-field-help">{{ $en ? 'Your email address is read-only.' : 'البريد الإلكتروني للقراءة فقط.' }}</p>@endif
                            @if($field === 'password')<p id="pf-password-help" class="pf-field-help">{{ $en ? 'Use at least 8 characters, different from your current password. Confirmation must match.' : 'استخدم 8 أحرف على الأقل، بكلمة مختلفة عن الحالية. يجب أن يتطابق التأكيد معها.' }}</p>@endif
                            <small id="{{ $field }}-error" class="text-danger"></small>
                        </div>
                    @endforeach
                </div>
                <div class="pf-form-actions">
                    <button type="submit" class="btn-primary pf-save"><i data-lucide="check"></i><i data-lucide="loader-circle" class="pf-spinner" hidden></i><span>{{ $section === 'personal' ? ($en?'Save Changes':'حفظ التغييرات') : ($en?'Change Password':'تغيير كلمة المرور') }}</span></button>
                    @if($section === 'personal')<button type="button" class="btn-outline" id="pf-reset"><i data-lucide="rotate-ccw"></i>{{ $en ? 'Reset' : 'إعادة تعيين' }}</button>@endif
                </div>
            </fieldset>
            <p role="status" class="pf-form-status" tabindex="-1"></p>
        </form>
    @endforeach
    <section id="settings" class="pf-form" role="tabpanel" aria-labelledby="pf-tab-settings" hidden>
        <h2><i data-lucide="settings"></i>{{ $en ? 'Account Settings' : 'إعدادات الحساب' }}</h2>
        <p class="pf-form-intro">{{ $en ? 'Use the same appearance and language controls available in the header.' : 'إعدادات المظهر واللغة نفسها المتاحة في رأس الصفحة.' }}</p>
        <div class="pf-preference"><div><h3><i data-lucide="sun-moon"></i>{{ $en ? 'Appearance' : 'المظهر' }}</h3><p id="pf-theme-value"></p><small>{{ $en ? 'Saved in this browser.' : 'يُحفظ في هذا المتصفح.' }}</small></div><button type="button" class="btn-outline" id="pf-theme-change"></button></div>
        <div class="pf-preference"><div><h3><i data-lucide="languages"></i>{{ $en ? 'Language' : 'اللغة' }}</h3><p>{{ $en ? 'English' : 'العربية' }}</p><small>{{ $en ? 'Changing language reloads the page. Save your changes first.' : 'تغيير اللغة يعيد تحميل الصفحة. احفظ تغييراتك أولًا.' }}</small></div><button type="button" class="btn-outline" id="pf-language-change">{{ $en ? 'Switch to العربية' : 'التبديل إلى English' }}</button></div>
    </section>
    <div class="pf-settings-notes">
        @foreach([['pencil',$en?'Keep details current':'بياناتك محدثة',$en?'Review your name and phone number when they change.':'راجع اسمك ورقم هاتفك عند تغيّرهما.'],['mail',$en?'Account email':'بريد الحساب',$en?'Your saved email stays visible and read-only.':'يبقى بريدك المسجّل ظاهرًا للقراءة فقط.'],['shield-check',$en?'Password privacy':'خصوصية كلمة المرور',$en?'Keep your password private.':'احتفظ بكلمة المرور لنفسك.']] as [$icon,$heading,$copy])
            <div><i data-lucide="{{ $icon }}"></i><h2>{{ $heading }}</h2><p>{{ $copy }}</p></div>
        @endforeach
    </div>
</section>
