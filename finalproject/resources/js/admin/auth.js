
import axios from 'axios';
import '../auth-ui';
const english = document.documentElement.lang === 'en';

const loginForm = document.getElementById('login-form');
const loginButton = document.getElementById('login-button');
const errorMessage = document.getElementById('error-message');

// Admin Login
loginForm.addEventListener('submit', async function (event) {

    event.preventDefault();

    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;

    errorMessage.style.display = 'none';

    loginButton.disabled = true;
    loginButton.textContent = (english ? 'Signing in…' : 'جارٍ تسجيل الدخول…');

    try {

        const response = await axios.post('/api/admin/login', {
            email: email,
            password: password
        }, {
            headers: {
                'Accept': 'application/json'
            }
        });

        if (response.data.success && response.data.token) {

            // Save Admin Token
            sessionStorage.setItem(
                'admin_token',
                response.data.token
            );

            // Save Admin Information
            sessionStorage.setItem(
                'admin_data',
                JSON.stringify(response.data.admin)
            );

            // Redirect to Dashboard
            window.location.replace('/admin/dashboard');

        } else {

            errorMessage.textContent = (english ? 'Unable to sign in.' : 'تعذّر تسجيل الدخول.');
            errorMessage.style.display = 'block';

        }

    } catch (error) {

        const message = error.response?.data?.message;
        const messages = new Map([
            ['Invalid email or password', (english ? 'Incorrect email or password.' : 'البريد الإلكتروني أو كلمة المرور غير صحيحة.')],
            ['Validation failed', (english ? 'Please check your login details.' : 'يرجى التحقق من بيانات تسجيل الدخول.')]
        ]);

        errorMessage.textContent =
            (error.response?.status === 429 ? (english ? 'Too many attempts. Try again later.' : 'محاولات كثيرة. يرجى المحاولة لاحقًا.') : messages.get(message)) ||
            (english ? 'Unable to reach the server.' : 'تعذّر الاتصال بالخادم.');

        errorMessage.style.display = 'block';

    } finally {

        loginButton.disabled = false;
        loginButton.textContent = (english ? 'Sign in' : 'تسجيل الدخول');

    }

});
