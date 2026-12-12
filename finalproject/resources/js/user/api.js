
import axios from 'axios';

const api = axios.create({
    baseURL: '/api/user',
    headers: {
        Accept: 'application/json',
        'Accept-Language': document.documentElement.lang
    }
});

export function clearAuth() {
    sessionStorage.removeItem('user_token');
    sessionStorage.removeItem('user_data');
}

export function saveAuth(data) {
    sessionStorage.setItem('user_token', data.token);
    sessionStorage.setItem('user_data', JSON.stringify({ id: data.user.id, name: data.user.name, email: data.user.email }));
}

api.interceptors.request.use(config => {
    const token = sessionStorage.getItem('user_token');
    if (token) config.headers.Authorization = `Bearer ${token}`;
    return config;
});

api.interceptors.response.use(response => response, error => {
    const isAuthRequest = ['/login', '/register'].includes(error.config?.url);

    const wrongRole = error.response?.status === 403 && error.response.data?.message === 'Unauthorized. User access only.';
    if ((error.response?.status === 401 || wrongRole) && !isAuthRequest
        && error.config?.headers?.Authorization === 'Bearer ' + sessionStorage.getItem('user_token')) {
        clearAuth();
        window.location.replace('/login');
    }

    return Promise.reject(error);
});

export default api;
