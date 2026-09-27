import {apiRequest, apiUrl, csrfToken} from './api.js';

export function streamUrl({lastMessageId = 0, lastReceiptId = 0} = {}) {
    return apiUrl('/stream', {
        last_message_id: lastMessageId,
        last_receipt_id: lastReceiptId,
    });
}

async function fetchWithAuthRetry(url, init = {}, retry = true) {
    const headers = {
        Accept: 'application/json',
        ...(init.headers || {}),
    };
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...init,
        headers,
    });
    if (response.status === 401 && retry) {
        const refreshed = await apiRequest('/token/refresh', {method: 'POST'}, false).catch(() => null);
        if (refreshed?.ok) {
            return fetchWithAuthRetry(url, init, false);
        }
    }
    return response;
}

export async function pollRealtime({lastMessageId = 0, lastReceiptId = 0} = {}) {
    const url = apiUrl('/poll', {
        last_message_id: lastMessageId,
        last_receipt_id: lastReceiptId,
    });
    const response = await fetchWithAuthRetry(url);
    if (response.status === 204) {
        return {messages: [], receipts: [], last_message_id: lastMessageId, last_receipt_id: lastReceiptId};
    }
    const payload = await response.json().catch(() => ({ok: false}));
    if (response.status === 429) {
        const err = new Error(payload.error || 'درخواست‌ها بیش از حد مجاز است.');
        err.status = 429;
        throw err;
    }
    if (!response.ok || payload.ok === false) {
        throw new Error(payload.error || 'Poll failed');
    }
    return payload.data;
}

export function parseStreamEventData(raw) {
    const payload = JSON.parse(raw);
    if (!payload?.ok || !payload.data) {
        throw new Error(payload?.error || 'Stream payload invalid');
    }
    return payload.data;
}

export {csrfToken};
