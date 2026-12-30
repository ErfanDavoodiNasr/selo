import {basePath} from './config.js';

/** @typedef {import('./apiTypes.js').ApiResponse} ApiResponse */

let refreshInFlight = null;

export function csrfToken() {
    return document.cookie
        .split(';')
        .map((item) => item.trim())
        .find((item) => item.startsWith('selo_csrf='))
        ?.split('=')
        .slice(1)
        .join('=') || '';
}

export function apiUrl(path, params = {}) {
    const url = new URL(`${basePath}/api${path}`, window.location.origin);
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            url.searchParams.set(key, value);
        }
    });
    return url.toString();
}

/**
 * @param {string} path
 * @param {{method?: string, body?: *, params?: Record<string, *>, headers?: Record<string, string>}} [options]
 * @param {boolean} [retry]
 * @returns {Promise<ApiResponse>}
 */
export async function apiRequest(path, options = {}, retry = true) {
    const headers = {
        Accept: 'application/json',
        ...(options.headers || {}),
    };

    const hasBody = options.body !== undefined;
    const isFormData = hasBody && options.body instanceof FormData;
    if (hasBody && !isFormData) {
        headers['Content-Type'] = 'application/json';
    }

    const csrf = csrfToken();
    if (csrf && ['POST', 'PUT', 'PATCH', 'DELETE'].includes((options.method || 'GET').toUpperCase())) {
        headers['X-CSRF-Token'] = csrf;
    }

    const response = await fetch(apiUrl(path, options.params), {
        credentials: 'same-origin',
        ...options,
        headers,
        body: hasBody && !isFormData ? JSON.stringify(options.body) : options.body,
    });

    if (response.status === 401 && retry && path !== '/token/refresh') {
        if (!refreshInFlight) {
            refreshInFlight = apiRequest('/token/refresh', {method: 'POST'}, false)
                .catch(() => null)
                .finally(() => {
                    refreshInFlight = null;
                });
        }
        const refreshed = await refreshInFlight;
        if (refreshed?.ok) {
            return apiRequest(path, options, false);
        }
    }

    const payload = await response.json().catch(() => ({
        ok: false,
        error: 'پاسخ سرور قابل خواندن نیست.',
    }));

    if (!response.ok || payload.ok === false) {
        throw new Error(payload.error || 'درخواست ناموفق بود.');
    }

    return payload;
}
