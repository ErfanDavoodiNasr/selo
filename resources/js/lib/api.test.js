import {afterEach, beforeEach, describe, expect, it, vi} from 'vitest';

function response(status, payload) {
    return {
        status,
        ok: status >= 200 && status < 300,
        json: vi.fn().mockResolvedValue(payload),
    };
}

describe('apiRequest', () => {
    let apiRequest;
    let fetchMock;

    beforeEach(async () => {
        vi.resetModules();
        document.cookie = 'selo_csrf=csrf-before; path=/';
        fetchMock = vi.fn();
        vi.stubGlobal('fetch', fetchMock);
        ({apiRequest} = await import('./api.js'));
    });

    afterEach(() => {
        document.cookie = 'selo_csrf=; Max-Age=0; path=/';
        vi.unstubAllGlobals();
    });

    it('sends same-origin credentials and the CSRF header on writes', async () => {
        fetchMock.mockResolvedValue(response(200, {ok: true, data: {saved: true}}));

        await expect(apiRequest('/me/settings', {method: 'PATCH', body: {muted: true}}))
            .resolves.toEqual({ok: true, data: {saved: true}});

        expect(fetchMock).toHaveBeenCalledOnce();
        const [, options] = fetchMock.mock.calls[0];
        expect(options.credentials).toBe('same-origin');
        expect(options.headers['X-CSRF-Token']).toBe('csrf-before');
        expect(options.body).toBe(JSON.stringify({muted: true}));
    });

    it('shares one refresh between simultaneous expired requests', async () => {
        const attempts = new Map();
        let refreshCalls = 0;
        fetchMock.mockImplementation(async (url, options) => {
            const pathname = new URL(url).pathname;
            if (pathname.endsWith('/token/refresh')) {
                refreshCalls += 1;
                await Promise.resolve();
                document.cookie = 'selo_csrf=csrf-after; path=/';
                return response(200, {ok: true});
            }

            const attempt = (attempts.get(pathname) || 0) + 1;
            attempts.set(pathname, attempt);
            if (attempt === 1) return response(401, {ok: false, error: 'expired'});
            expect(options.headers['X-CSRF-Token']).toBe('csrf-after');
            return response(200, {ok: true, data: {path: pathname}});
        });

        const result = await Promise.all([
            apiRequest('/messages', {method: 'POST', body: {body: 'a'}}),
            apiRequest('/conversations', {method: 'POST', body: {user_id: 1}}),
        ]);

        expect(refreshCalls).toBe(1);
        expect(result).toHaveLength(2);
        expect(result.every((item) => item.ok)).toBe(true);
    });
});
