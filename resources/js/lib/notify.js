/**
 * @param {string} message
 * @param {'error'|'success'} [type]
 * @returns {{message: string, type: 'error'|'success'}}
 */
export function createToast(message, type = 'error') {
    const text = String(message || '').trim();
    return {message: text, type: type === 'success' ? 'success' : 'error'};
}
