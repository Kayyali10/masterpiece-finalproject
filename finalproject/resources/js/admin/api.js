
import axios from 'axios';

// Admin Axios Instance
const api = axios.create({

    baseURL: '/api/admin',

    headers: {
        'Accept': 'application/json'
    }

});

// Request Interceptor
api.interceptors.request.use(

    function (config) {

        const token = sessionStorage.getItem('admin_token');

        if (token) {

            config.headers.Authorization = `Bearer ${token}`;

        }

        return config;

    },

    function (error) {

        return Promise.reject(error);

    }

);

// Response Interceptor
api.interceptors.response.use(

    function (response) {

        return response;

    },

    function (error) {

        if (
            error.response?.status === 401 &&
            error.config?.url !== '/login'
        ) {

            sessionStorage.removeItem('admin_token');
            sessionStorage.removeItem('admin_data');

            window.location.replace('/admin/login');

        }

        return Promise.reject(error);

    }

);

export default api;
