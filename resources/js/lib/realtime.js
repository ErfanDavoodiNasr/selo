import {apiUrl} from './api.js';

export function streamUrl({lastMessageId = 0, lastReceiptId = 0} = {}) {
    return apiUrl('/stream', {
        last_message_id: lastMessageId,
        last_receipt_id: lastReceiptId,
    });
}

export async function pollRealtime({lastMessageId = 0, lastReceiptId = 0} = {}) {
    const url = apiUrl('/poll', {
        last_message_id: lastMessageId,
        last_receipt_id: lastReceiptId,
    });
    const response = await fetch(url, {credentials: 'same-origin', headers: {Accept: 'application/json'}});
    if (response.status === 204) {
        return {messages: [], receipts: [], last_message_id: lastMessageId, last_receipt_id: lastReceiptId};
    }
    const payload = await response.json().catch(() => ({ok: false}));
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
