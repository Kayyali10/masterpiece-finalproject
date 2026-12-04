
import api, { saveAuth } from './api';

const form = document.getElementById('auth-form');
const submitButton = document.getElementById('auth-submit');
const errorBox = document.getElementById('auth-error');
const isRegister = form.dataset.mode === 'register';

document.getElementById('show-password')?.addEventListener('change', event => {
    form.querySelectorAll('[name="password"], [name="password_confirmation"]').forEach(input => {
        input.type = event.target.checked ? 'text' : 'password';
    });
});

function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
}

form.addEventListener('submit', async event => {
    event.preventDefault();
    errorBox.hidden = true;

    const data = Object.fromEntries(new FormData(form));
    const originalText = submitButton.textContent;

    if (isRegister && data.password !== data.password_confirmation) {
        showError('كلمتا المرور غير متطابقتين.');
        return;
    }

    submitButton.disabled = true;
    submitButton.textContent = 'يرجى الانتظار...';

    try {
        const response = await api.post(isRegister ? '/register' : '/login', data);

        if (!response.data.success || !response.data.token || !response.data.user) {
            throw new Error('Authentication failed');
        }

        saveAuth(response.data);
        window.location.href = '/';

    } catch (error) {
        const status = error.response?.status;
        const errors = error.response?.data?.errors;

        if (status === 401) {
            showError('البريد الإلكتروني أو كلمة المرور غير صحيحة.');
        } else if (status === 422 && errors) {
            showError(Object.values(errors).flat().join(' — '));
        } else if (status === 429) {
            showError('محاولات كثيرة، يرجى المحاولة لاحقًا.');
        } else {
            showError('حدث خطأ، يرجى المحاولة مرة أخرى.');
        }
    } finally {
        submitButton.disabled = false;
        submitButton.textContent = originalText;
    }
});
