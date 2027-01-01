const TOKEN_KEY = 'petarasa_access_token';
const USER_KEY = 'petarasa_user_profile';

export function getApiBaseUrl() {
    const fromEnv = import.meta.env?.VITE_API_BASE_URL;
    if (fromEnv && typeof fromEnv === 'string' && fromEnv.trim() !== '') {
        return fromEnv.replace(/\/+$/, '');
    }
    const meta = document.querySelector('meta[name="api-base-url"]')?.getAttribute('content');
    return (meta || '/api').replace(/\/+$/, '');
}

export function getToken() {
    try {
        return localStorage.getItem(TOKEN_KEY);
    } catch {
        return null;
    }
}

export function getStoredUser() {
    try {
        const raw = localStorage.getItem(USER_KEY);
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
}

export function setSession(token, user) {
    try {
        if (token) localStorage.setItem(TOKEN_KEY, token);
        if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
    } catch {
        // Abaikan jika storage browser diblokir
    }
}

export function clearSession() {
    try {
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem(USER_KEY);
    } catch {
        // Abaikan
    }
}

let expiredRedirectQueued = false;

function handleExpiredSession(skipRedirect = false) {
    clearSession();
    window.dispatchEvent(new CustomEvent('petarasa:auth-changed', { detail: { user: null } }));

    if (!skipRedirect && !expiredRedirectQueued && window.location.pathname !== '/login') {
        expiredRedirectQueued = true;
        window.dispatchEvent(
            new CustomEvent('petarasa:toast', {
                detail: { type: 'error', message: 'Sesi login Anda telah berakhir. Silakan masuk kembali.' },
            })
        );
        setTimeout(() => {
            window.location.href = '/login';
        }, 900);
    }
}

/**
 * Fungsi fetch terpusat untuk seluruh permintaan ke Laravel RESTful API.
 * Otomatis menyisipkan Bearer Token, mengelola FormData vs JSON,
 * memetakan error validasi 422, dan menangani 401 secara global.
 */
export async function apiFetch(endpoint, options = {}) {
    const { skipAuthRedirect = false, headers: customHeaders = {}, ...restOptions } = options;
    const token = getToken();
    const isFormData = restOptions.body instanceof FormData;

    const headers = {
        Accept: 'application/json',
        ...customHeaders,
    };

    if (!isFormData && restOptions.body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    const normalizedEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
    const response = await fetch(`${getApiBaseUrl()}${normalizedEndpoint}`, {
        ...restOptions,
        headers,
    });

    const contentType = response.headers.get('content-type') || '';
    const isJson = contentType.includes('application/json');
    const body = response.status === 204 ? null : isJson ? await response.json().catch(() => null) : null;

    if (response.status === 401) {
        handleExpiredSession(skipAuthRedirect);
        const err = new Error(body?.message || 'Sesi tidak valid atau telah berakhir.');
        err.status = 401;
        err.body = body;
        throw err;
    }

    if (!response.ok) {
        const err = new Error(body?.message || `Permintaan gagal (HTTP ${response.status}).`);
        err.status = response.status;
        err.body = body;
        err.errors = body?.errors || null;
        throw err;
    }

    return body;
}

export async function syncCurrentUser() {
    const token = getToken();
    if (!token) {
        return null;
    }
    try {
        const res = await apiFetch('/auth/me', { skipAuthRedirect: true });
        if (res?.user) {
            setSession(token, res.user);
            return res.user;
        }
        clearSession();
        return null;
    } catch {
        clearSession();
        return null;
    }
}
