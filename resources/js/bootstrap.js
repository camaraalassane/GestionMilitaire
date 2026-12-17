import axios from 'axios';
import { redirectToLogin, safeReloadOnce, syncCsrfToken } from './Utils/sessionSync';

window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;

syncCsrfToken();

window.axios.interceptors.response.use(
    (response) => {
        const responseUrl = response?.request?.responseURL || '';
        if (
            response?.config?.responseType !== 'blob' &&
            typeof response?.data === 'string' &&
            responseUrl.includes('/login') &&
            !window.location.pathname.startsWith('/login')
        ) {
            redirectToLogin();
            return Promise.reject(new Error('Session expirée'));
        }
        return response;
    },
    async (error) => {
        const status = error?.response?.status;
        const originalRequest = error?.config;

        if (status === 401) {
            redirectToLogin();
            return Promise.reject(error);
        }

        if (
            status === 419 &&
            originalRequest &&
            !originalRequest._csrfRetried &&
            !String(originalRequest.url || '').includes('/session/keep-alive')
        ) {
            originalRequest._csrfRetried = true;
            try {
                const keepAliveRes = await window.axios.get('/session/keep-alive');
                const freshToken = keepAliveRes?.data?.csrf_token;
                if (freshToken) {
                    syncCsrfToken(freshToken);
                    originalRequest.headers = originalRequest.headers || {};
                    originalRequest.headers['X-CSRF-TOKEN'] = freshToken;
                    return window.axios(originalRequest);
                }
            } catch {
                if (window.location.pathname.startsWith('/login')) {
                    safeReloadOnce('gm_login_419_reload_ts');
                } else {
                    redirectToLogin();
                }
                return Promise.reject(error);
            }
        }

        return Promise.reject(error);
    }
);
