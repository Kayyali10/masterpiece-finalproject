
import axios from 'axios';

const token = sessionStorage.getItem('admin_token');

const dashboardContent = document.getElementById('dashboard-content');
const loadingMessage = document.getElementById('loading-message');
const welcomeMessage = document.getElementById('welcome-message');
const logoutButton = document.getElementById('logout-button');

// Clear Authentication Data
function clearAuth() {

    sessionStorage.removeItem('admin_token');
    sessionStorage.removeItem('admin_data');

}

// Redirect to Login
function redirectToLogin() {

    clearAuth();

    window.location.replace('/admin/login');

}

// Axios Instance
const api = axios.create({

    baseURL: '/api/admin',

    headers: {
        'Accept': 'application/json',
        'Authorization': `Bearer ${token}`
    }

});

// Verify Admin Authentication
async function initializeDashboard() {

    if (!token) {

        redirectToLogin();

        return;

    }

    try {

        const response = await api.get('/dashboard');

        if (response.data.success) {

            const admin = JSON.parse(
                sessionStorage.getItem('admin_data') || '{}'
            );

            welcomeMessage.textContent =
                `Welcome, ${admin.name || 'Admin'}!`;

            loadingMessage.hidden = true;

            dashboardContent.hidden = false;

            console.log('Dashboard API Response:', response.data);

        } else {

            loadingMessage.textContent =
                'Unable to load dashboard data.';

        }

    } catch (error) {

        if (
            error.response?.status === 401 ||
            error.response?.status === 403
        ) {

            redirectToLogin();

        } else {

            loadingMessage.textContent =
                'Unable to connect to the dashboard API.';

            console.error(error);

        }

    }

}

// Admin Logout
logoutButton.addEventListener('click', async function () {

    logoutButton.disabled = true;

    try {

        await api.post('/logout');

        redirectToLogin();

    } catch (error) {

        if (
            error.response?.status === 401 ||
            error.response?.status === 403
        ) {

            redirectToLogin();

        } else {

            alert('Logout failed. Please try again.');

        }

    } finally {

        logoutButton.disabled = false;

    }

});

// Initialize Dashboard
initializeDashboard();
