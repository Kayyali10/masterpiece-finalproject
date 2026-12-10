import api, { clearAuth } from './api';

const page = document.querySelector('#profile-page');
const personal = page.querySelector('#personal');
const security = page.querySelector('#security');
const loading = page.querySelector('#profile-loading');
const retry = page.querySelector('#profile-retry');

function display(user) {
    for (const field of ['name', 'email', 'phone']) personal.elements[field].value = user[field] ?? '';
    page.querySelector('#profile-name').textContent = user.name;
    sessionStorage.setItem('user_data', JSON.stringify({ id: user.id, name: user.name, email: user.email, phone: user.phone }));
    window.dispatchEvent(new Event('profile-updated'));
}

async function load() {
    retry.hidden = true;
    loading.textContent = 'جارٍ تحميل معلومات الحساب…';
    try {
        const { data } = await api.get('/profile');
        display(data.data);
        page.querySelectorAll('fieldset').forEach(fieldset => fieldset.disabled = false);
        loading.textContent = '';
    } catch {
        loading.textContent = 'تعذر تحميل معلومات الحساب.';
        retry.hidden = false;
    }
}

async function submit(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const fields = form.querySelector('fieldset');
    if (fields.disabled) return;
    const payload = Object.fromEntries(new FormData(form));
    delete payload.email;
    fields.disabled = true;
    form.querySelectorAll('small').forEach(node => node.textContent = '');
    const status = form.querySelector('[role=status]');
    status.textContent = 'جارٍ الحفظ…';
    try {
        if (form === personal) {
            const { data } = await api.patch('/profile', payload);
            display(data.data);
            status.textContent = data.message;
        } else {
            await api.patch('/profile/password', payload);
            clearAuth();
            form.reset();
            window.alert('تم تغيير كلمة المرور بنجاح. يرجى تسجيل الدخول مجددًا.');
            location.replace('/login');
        }
    } catch (error) {
        const response = error.response?.data;
        status.textContent = response?.message || 'تعذر حفظ التغييرات.';
        for (const [name, messages] of Object.entries(response?.errors || {})) {
            const node = document.getElementById(name + '-error');
            if (node) node.textContent = messages[0];
        }
    } finally {
        fields.disabled = false;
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
