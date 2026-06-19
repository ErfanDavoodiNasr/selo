import {useEffect, useRef} from 'react';
import {parseStreamEventData, streamUrl} from '../lib/realtime.js';
import {config} from '../lib/config.js';
import {useRealtimeEvents} from './useRealtimeEvents.js';

const CHAT_REFRESH_MS = 15000;
const SSE_RETRY_MS = Number(config.realtime?.sse_retry_ms) || 2000;
const MAX_SSE_FAILURES = 3;

export function useRealtimeSse({
                                   user,
                                   loadChats,
                                   onError,
                                   onFallback,
                                   ...rest
                               }) {
    const cursorsRef = useRef({lastMessageId: 0, lastReceiptId: 0});
    const handleEvents = useRealtimeEvents({loadChats, onError, ...rest});
    const failuresRef = useRef(0);

    useEffect(() => {
        if (!user) return undefined;

        let cancelled = false;
        let source = null;
        let reconnectTimer = null;
        let chatTimer = null;

        function scheduleReconnect() {
            if (cancelled) return;
            failuresRef.current += 1;
            if (failuresRef.current >= MAX_SSE_FAILURES) {
                onFallback?.();
                return;
            }
            reconnectTimer = window.setTimeout(connect, SSE_RETRY_MS);
        }

        function connect() {
            if (cancelled || document.hidden) return;

            source?.close();
            source = new EventSource(streamUrl(cursorsRef.current), {withCredentials: true});

            source.addEventListener('update', (event) => {
                failuresRef.current = 0;
                try {
                    const data = parseStreamEventData(event.data);
                    handleEvents(data).then((cursors) => {
                        if (!cursors || cancelled) return;
                        cursorsRef.current = {
                            lastMessageId: cursors.lastMessageId ?? cursorsRef.current.lastMessageId,
                            lastReceiptId: cursors.lastReceiptId ?? cursorsRef.current.lastReceiptId,
                        };
                        source?.close();
                        connect();
                    }).catch((err) => {
                        onError?.(err.message || 'خطا در دریافت بروزرسانی‌ها');
                    });
                } catch (err) {
                    onError?.(err.message || 'خطا در دریافت بروزرسانی‌ها');
                }
            });

            source.onerror = () => {
                source?.close();
                scheduleReconnect();
            };
        }

        connect();

        chatTimer = window.setInterval(() => {
            if (!document.hidden && !cancelled) {
                loadChats().catch((err) => {
                    onError?.(err.message || 'خطا در بروزرسانی فهرست گفتگوها');
                });
            }
        }, CHAT_REFRESH_MS);

        const onVisibility = () => {
            if (document.hidden) {
                source?.close();
                return;
            }
            failuresRef.current = 0;
            connect();
        };
        document.addEventListener('visibilitychange', onVisibility);

        return () => {
            cancelled = true;
            source?.close();
            if (reconnectTimer) window.clearTimeout(reconnectTimer);
            if (chatTimer) window.clearInterval(chatTimer);
            document.removeEventListener('visibilitychange', onVisibility);
        };
    }, [user, loadChats, onError, onFallback, handleEvents]);
}
