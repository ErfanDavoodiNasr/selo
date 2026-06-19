import {useEffect, useRef} from 'react';
import {pollRealtime} from '../lib/realtime.js';
import {config} from '../lib/config.js';
import {useRealtimeEvents} from './useRealtimeEvents.js';

const POLL_MS = Number(config.realtime?.poll_interval_ms) || 3500;
const CHAT_REFRESH_MS = 15000;

export function useRealtimePoll(props) {
    const {user, loadChats, onError} = props;
    const cursorsRef = useRef({lastMessageId: 0, lastReceiptId: 0});
    const handleEvents = useRealtimeEvents(props);

    useEffect(() => {
        if (!user) return undefined;

        let cancelled = false;

        async function tick() {
            if (document.hidden || cancelled) return;
            try {
                const data = await pollRealtime(cursorsRef.current);
                const cursors = await handleEvents(data);
                if (cursors) {
                    cursorsRef.current = {
                        lastMessageId: cursors.lastMessageId ?? cursorsRef.current.lastMessageId,
                        lastReceiptId: cursors.lastReceiptId ?? cursorsRef.current.lastReceiptId,
                    };
                }
            } catch (err) {
                onError?.(err.message || 'خطا در دریافت بروزرسانی‌ها');
            }
        }

        const pollTimer = window.setInterval(tick, POLL_MS);
        const chatTimer = window.setInterval(() => {
            if (!document.hidden && !cancelled) {
                loadChats().catch((err) => {
                    onError?.(err.message || 'خطا در بروزرسانی فهرست گفتگوها');
                });
            }
        }, CHAT_REFRESH_MS);

        tick();

        return () => {
            cancelled = true;
            window.clearInterval(pollTimer);
            window.clearInterval(chatTimer);
        };
    }, [user, loadChats, onError, handleEvents]);
}
