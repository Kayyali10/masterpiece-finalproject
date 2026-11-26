
import axios from 'axios';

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
    loginButton.textContent = 'Logging in...';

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

            errorMessage.textContent = 'Login failed.';
            errorMessage.style.display = 'block';

        }

    } catch (error) {

        errorMessage.textContent =
            error.response?.data?.message ||
            'Unable to connect to the server.';

        errorMessage.style.display = 'block';

    } finally {

        loginButton.disabled = false;
        loginButton.textContent = 'Login';

    }

});
