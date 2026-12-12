import '../auth-ui';
const english = document.documentElement.lang === 'en';
import api, { saveAuth } from './api';

const form = document.getElementById('auth-form');
const submitButton = document.getElementById('auth-submit');
const errorBox = document.getElementById('auth-error');
const isRegister = form?.dataset.mode === 'register';


function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
}

form?.addEventListener('submit', async event => {
    event.preventDefault();
    errorBox.hidden = true;

    const data = Object.fromEntries(new FormData(form));
    const originalText = submitButton.textContent;

    if (isRegister && data.password !== data.password_confirmation) {
        showError((english ? 'The passwords do not match.' : 'كلمتا المرور غير متطابقتين.'));
        return;
    }

    submitButton.disabled = true;
    submitButton.textContent = (english ? 'Please wait…' : 'يرجى الانتظار...');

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
            showError((english ? 'Incorrect email or password.' : 'البريد الإلكتروني أو كلمة المرور غير صحيحة.'));
        } else if (status === 422 && errors) {
            showError(Object.values(errors).flat().join(' — '));
        } else if (status === 429) {
            showError((english ? 'Too many attempts. Try again later.' : 'محاولات كثيرة، يرجى المحاولة لاحقًا.'));
        } else {
            showError((english ? 'Something went wrong. Please try again.' : 'حدث خطأ، يرجى المحاولة مرة أخرى.'));
        }
    } finally {
        submitButton.disabled = false;
        submitButton.textContent = originalText;
    }
});
