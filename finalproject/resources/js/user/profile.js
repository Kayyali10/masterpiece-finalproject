import '../../css/user/profile.css';
import { createIcons, UserRound, House, Pencil, ShieldCheck, Package, ClipboardList, Bell, Headset, LogOut, ArrowLeft, MailCheck, LockKeyhole, Settings, Mail, Phone, Eye, EyeOff, Check, RotateCcw, LoaderCircle, SunMoon, Languages, ChevronDown } from 'lucide';
import api, { clearAuth } from './api';

const page = document.querySelector('#profile-page');
const en=document.documentElement.lang==='en';
const t=(ar,eng)=>en?eng:ar;
const number=new Intl.NumberFormat(en?'en-JO':'ar-JO');
let currentUser;
createIcons({root:page,icons:{UserRound,House,Pencil,ShieldCheck,Package,ClipboardList,Bell,Headset,LogOut,ArrowLeft,MailCheck,LockKeyhole,Settings,Mail,Phone,Eye,EyeOff,Check,RotateCcw,LoaderCircle,SunMoon,Languages,ChevronDown},attrs:{'aria-hidden':'true'}});
const personal = page.querySelector('#personal');
const security = page.querySelector('#security');
const loading = page.querySelector('#profile-loading');
const retry = page.querySelector('#profile-retry');

function display(user) {
    for (const field of ['name', 'email', 'phone']) personal.elements[field].value = user[field] ?? '';
    page.querySelector('#profile-name').textContent = user.name;
    currentUser=user;
    page.querySelector('#pf-sidebar-name').textContent=user.name;
    for(const key of ['name','email','phone'])page.querySelector('#pf-info-'+key).textContent=user[key]||t('غير مضاف','Not provided');
    const joined=page.querySelector('#pf-joined');
    joined.hidden=!user.created_at||!Number.isFinite(Date.parse(user.created_at));
    if(!joined.hidden)joined.textContent=t('تاريخ التسجيل: ','Joined ')+new Date(user.created_at).toLocaleDateString(en?'en-JO':'ar-JO',{year:'numeric',month:'long',day:'numeric'});
    page.querySelector('#pf-verified').textContent=user.email_verified_at?t('البريد الإلكتروني موثّق','Email verified'):t('البريد الإلكتروني غير موثّق','Email not verified');
    routeView();
    sessionStorage.setItem('user_data', JSON.stringify({ id: user.id, name: user.name, email: user.email, phone: user.phone }));
    window.dispatchEvent(new Event('profile-updated'));
}

async function load() {
    retry.hidden = true;
    loading.textContent = t('جارٍ تحميل معلومات الحساب…','Loading your account…');
    try {
        const { data } = await api.get('/profile');
        display(data.data);
        page.querySelectorAll('fieldset').forEach(fieldset => fieldset.disabled = false);
        loading.textContent = '';
        loadCounts();
    } catch {
        loading.textContent = t('تعذر تحميل معلومات الحساب.','Unable to load your account.');
        retry.hidden = false;
    }
}

async function submit(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const fields = form.querySelector('fieldset');
    if (fields.disabled) return;
    clearFeedback(form);
    if (!validate(form)) return;
    const payload = Object.fromEntries(new FormData(form));
    delete payload.email;
    setBusy(form, true);
    const status = form.querySelector('[role=status]');
    status.textContent = t('جارٍ الحفظ…','Saving…');
    try {
        if (form === personal) {
            const { data } = await api.patch('/profile', payload);
            display(data.data);
            status.dataset.state = 'success';
            status.textContent = t('تم حفظ التغييرات بنجاح.','Your changes have been saved.');
        } else {
            await api.patch('/profile/password', payload);
            clearAuth();
            form.reset();
            maskPasswords();
            status.dataset.state = 'success';
            status.textContent = t('تم تغيير كلمة المرور. سجّل الدخول مجددًا.','Password changed. Please sign in again.');
            window.alert(t('تم تغيير كلمة المرور بنجاح. يرجى تسجيل الدخول مجددًا.','Password changed. Please sign in again.'));
            location.replace('/login');
        }
    } catch (error) {
        const response = error.response?.data;
        status.dataset.state = 'error';
        status.textContent = error.response?.status === 422
            ? t('راجع البيانات المبيّنة أدناه.','Please review the highlighted information.')
            : t('تعذّر حفظ التغييرات. احتُفظ بمدخلاتك، حاول مجددًا.','Unable to save. Your entries have been kept. Please try again.');
        for (const [name, messages] of Object.entries(response?.errors || {})) {
            const input = form.elements[name];
            if (!input) continue;
            const message = name === 'current_password'
                ? t('كلمة المرور الحالية غير صحيحة.','Your current password is incorrect.')
                : fieldMessage(input) || (en ? messages[0] : t('تحقّق من قيمة هذا الحقل.','Check this field.'));
            fieldError(input, message);
        }
        if (response?.message === 'لا توجد كلمة مرور لهذا الحساب.') status.textContent = t(response.message,'This account has no password.');
    } finally {
        setBusy(form, false);
        if(status.dataset.state==='error')form.querySelector('[aria-invalid="true"]')?.focus();
    }
}

if (sessionStorage.getItem('user_token')) {
    personal.addEventListener('submit', submit);
    security.addEventListener('submit', submit);
    retry.addEventListener('click', load);
    load();
} else {
    location.replace('/login');
}

function routeView(){
    const section=['#personal','#settings','#security'].includes(location.hash)?location.hash.slice(1):'overview';
    page.classList.toggle('pf-is-editing',section!=='overview');
    page.querySelector('#pf-overview').hidden=!currentUser||section!=='overview';
    page.querySelector('#pf-editor').hidden=!currentUser||section==='overview';
    personal.hidden=section!=='personal';
    security.hidden=section!=='security';
    const settings=page.querySelector('#settings');
    settings.hidden=section!=='settings';
    const titles={overview:t('الملف الشخصي','Profile Overview'),personal:t('تعديل الملف الشخصي','Edit Profile'),settings:t('إعدادات الحساب','Account Settings'),security:t('تغيير كلمة المرور','Change Password')};
    page.querySelector('#pf-page-title').textContent=titles[section];
    page.querySelector('#pf-breadcrumb').textContent=t('حسابي / ','My Account / ')+titles[section];
    page.querySelector('#pf-page-description').textContent=section==='overview'
        ? t('معلومات حسابك ونشاطك في مكان واحد.','Your account information and activity in one place.')
        : t('حدّث معلوماتك واضبط إعدادات حسابك.','Update your information and account preferences.');
    document.title=titles[section]+' | WildGuard';
    page.querySelectorAll('[data-profile-tab]').forEach(tab=>{
        const selected=tab.dataset.profileTab===section;
        tab.setAttribute('aria-selected',String(selected));
        tab.tabIndex=selected?0:-1;
    });
    const panel={personal,security,settings}[section];
    if(currentUser&&panel&&!panel.dataset.revealed){
        panel.dataset.revealed='true';
        panel.classList.add('pf-editor-reveal');
        panel.addEventListener('animationend',()=>panel.classList.remove('pf-editor-reveal'),{once:true});
    }
    page.querySelectorAll('[data-account-section]').forEach(a=>{
        if(a.dataset.accountSection===section)a.setAttribute('aria-current','page');
        else a.removeAttribute('aria-current');
    });
}
window.addEventListener('hashchange',routeView);
window.addEventListener('popstate',routeView);
routeView();
page.querySelector('#pf-logout').onclick=()=>document.getElementById('logout-button')?.click();
const unread=page.querySelector('#pf-count-unread'),badge=document.getElementById('bell-count');
function mirrorUnread(){
    const value=badge?.textContent.trim();
    if(/^\d+$/.test(value))unread.textContent=number.format(Number(value));
}
const badgeObserver=new MutationObserver(mirrorUnread);
if(badge){badgeObserver.observe(badge,{childList:true,subtree:true,characterData:true});mirrorUnread();}
let countRequest=0;
async function loadCounts(){
    const version=++countRequest;
    const results=await Promise.allSettled([
        api.get('/orders',{params:{per_page:1}}),
        api.get('/creature-reports/statistics'),
        api.get('/bite-reports/statistics')
    ]);
    if(version!==countRequest)return;
    const getCount=(index,key)=>results[index].status==='fulfilled'?results[index].value.data.data[key]:null;
    const orders=getCount(0,'total'),creature=getCount(1,'total_reports'),bite=getCount(2,'total_reports');
    page.querySelector('#pf-count-orders').textContent=Number.isInteger(orders)?number.format(orders):'—';
    page.querySelector('#pf-count-reports').textContent=Number.isInteger(creature)&&Number.isInteger(bite)?number.format(creature+bite):'—';
    const failed=results.some(r=>r.status==='rejected');
    page.querySelector('#pf-stats-error').hidden=!failed;
    page.querySelector('#pf-stats-error').textContent=failed?t('تعذّر تحميل بعض أعداد النشاط.','Some activity counts could not be loaded.'):'';
    page.querySelector('#pf-stats-retry').hidden=!failed;
}
page.querySelector('#pf-stats-retry').onclick=loadCounts;
page.addEventListener('focusin',e=>{
    if(!e.target.closest('#pf-editor')&&!e.target.matches(':focus-visible'))return;
    const a=document.querySelector('.chatbot-launcher')?.getBoundingClientRect(),b=e.target.getBoundingClientRect();
    if(a&&b.left<a.right&&b.right>a.left&&b.bottom>a.top&&b.top<a.bottom)e.target.scrollIntoView({block:'center',behavior:'instant'});
});
window.addEventListener('pagehide',()=>badgeObserver.disconnect(),{once:true});

function navigate(section) {
    const mobileNavigationOpen=page.querySelector('#pf-nav-toggle').getAttribute('aria-expanded')==='true'&&matchMedia('(max-width:900px)').matches;
    page.querySelector('#pf-nav-toggle').setAttribute('aria-expanded','false');
    if (location.hash !== '#'+section) history.pushState(null,'','#'+section);
    routeView();
    if(mobileNavigationOpen&&section!=='overview')page.querySelector('[data-profile-tab="'+section+'"]').focus();
}
page.querySelectorAll('a[href]').forEach(link=>link.addEventListener('click',event=>{
    const url=new URL(link.href);
    if(event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||url.pathname!==location.pathname||!['#overview','#personal','#settings','#security'].includes(url.hash))return;
    event.preventDefault();
    navigate(url.hash.slice(1));
}));
const tabs=[...page.querySelectorAll('[data-profile-tab]')];
page.querySelector('#pf-nav-toggle').onclick=event=>{
    const button=event.currentTarget;
    button.setAttribute('aria-expanded',String(button.getAttribute('aria-expanded')!=='true'));
};
tabs.forEach((tab,index)=>{
    tab.onclick=()=>navigate(tab.dataset.profileTab);
    tab.onkeydown=event=>{
        const direction=document.documentElement.dir==='rtl'?-1:1;
        let next;
        if(event.key==='ArrowRight')next=(index+direction+tabs.length)%tabs.length;
        if(event.key==='ArrowLeft')next=(index-direction+tabs.length)%tabs.length;
        if(event.key==='Home')next=0;
        if(event.key==='End')next=tabs.length-1;
        if(next===undefined)return;
        event.preventDefault();tabs[next].focus();navigate(tabs[next].dataset.profileTab);
    };
});

function clearFeedback(form) {
    form.querySelectorAll('[aria-invalid]').forEach(input=>input.removeAttribute('aria-invalid'));
    form.querySelectorAll('small.text-danger').forEach(node=>node.textContent='');
    const status=form.querySelector('[role=status]');
    status.textContent='';delete status.dataset.state;
}
function fieldMessage(input) {
    if(input.required&&!input.value.trim())return t('هذا الحقل مطلوب.','This field is required.');
    if(input.name==='name'&&input.value.length>255)return t('الحد الأقصى للاسم 255 حرفًا.','Use no more than 255 characters.');
    if(input.name==='phone'&&input.value.length>20)return t('الحد الأقصى لرقم الهاتف 20 حرفًا.','Use no more than 20 characters.');
    if(['password','password_confirmation'].includes(input.name)&&input.value.length<8)return t('يجب أن تحتوي كلمة المرور على 8 أحرف على الأقل.','Use at least 8 characters.');
    if(input.name==='password'&&input.value===security.elements.current_password.value)return t('اختر كلمة مرور مختلفة عن الحالية.','Choose a password different from your current one.');
    if(input.name==='password_confirmation'&&input.value!==security.elements.password.value)return t('تأكيد كلمة المرور غير متطابق.','Password confirmation does not match.');
    return '';
}
function fieldError(input,message) {
    input.setAttribute('aria-invalid','true');
    page.querySelector('#'+input.name+'-error').textContent=message;
}
function validate(form) {
    for(const input of form.querySelectorAll('input:not([readonly])')){
        const message=fieldMessage(input);
        if(message)fieldError(input,message);
    }
    const first=form.querySelector('[aria-invalid=true]');
    if(first){
        const status=form.querySelector('[role=status]');
        status.dataset.state='error';status.textContent=t('راجع البيانات المبيّنة أدناه.','Please review the highlighted information.');
        first.focus();return false;
    }
    return true;
}
function setBusy(form,busy) {
    form.querySelector('fieldset').disabled=busy;
    form.setAttribute('aria-busy',String(busy));
    const button=form.querySelector('.pf-save');
    button.querySelector('.pf-spinner').hidden=!busy;
    button.querySelector('svg:not(.pf-spinner)').hidden=busy;
    button.querySelector('span').textContent=busy?t('جارٍ الحفظ…','Saving…'):(form===personal?t('حفظ التغييرات','Save Changes'):t('تغيير كلمة المرور','Change Password'));
}
page.querySelector('#pf-reset').onclick=()=>{
    if(!currentUser||personal.querySelector('fieldset').disabled)return;
    for(const key of ['name','email','phone'])personal.elements[key].value=currentUser[key]??'';
    clearFeedback(personal);
};
for(const form of [personal,security])form.addEventListener('input',event=>{
    if(event.target.name){
        event.target.removeAttribute('aria-invalid');
        page.querySelector('#'+event.target.name+'-error').textContent='';
        const status=form.querySelector('[role=status]');status.textContent='';delete status.dataset.state;
    }
});
function visibility(button,visible) {
    const input=security.elements[button.dataset.passwordToggle];
    input.type=visible?'text':'password';
    button.setAttribute('aria-pressed',String(visible));
    const label=input.labels[0].textContent.replace('*','').trim();
    button.setAttribute('aria-label',(visible?t('إخفاء ','Hide '):t('إظهار ','Show '))+label);
    const icons=button.querySelectorAll('svg');icons[0].hidden=visible;icons[1].hidden=!visible;
}
function maskPasswords(){page.querySelectorAll('[data-password-toggle]').forEach(button=>visibility(button,false));}
page.querySelectorAll('[data-password-toggle]').forEach(button=>button.onclick=()=>visibility(button,button.getAttribute('aria-pressed')!=='true'));
function themeValue(){
    const dark=document.documentElement.classList.contains('dark');
    page.querySelector('#pf-theme-value').textContent=dark?t('داكن','Dark'):t('فاتح','Light');
    page.querySelector('#pf-theme-change').textContent=dark?t('استخدام المظهر الفاتح','Use Light Mode'):t('استخدام المظهر الداكن','Use Dark Mode');
}
page.querySelector('#pf-theme-change').onclick=()=>document.getElementById('theme-toggle')?.click();
page.querySelector('#pf-language-change').onclick=()=>document.querySelector('#site-header form[action*="/language/"]')?.requestSubmit();
const themeObserver=new MutationObserver(themeValue);
themeObserver.observe(document.documentElement,{attributes:true,attributeFilter:['class']});
themeValue();
window.addEventListener('pagehide',()=>themeObserver.disconnect(),{once:true});
