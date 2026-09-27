import {useEffect, useRef} from 'react';
import {pollRealtime} from '../lib/realtime.js';
import {config} from '../lib/config.js';
import {useRealtimeEvents} from './useRealtimeEvents.js';

const POLL_MS = Number(config.realtime?.poll_interval_ms) || 3500;
const CHAT_REFRESH_MS = 15000;

export function useRealtimePoll(props) {
    const {user, loadChats, onError} = props;
    const cursorsRef = useRef({lastMessageId: 0, lastReceiptId: 0});
    const inFlightRef = useRef(false);
    const backoffUntilRef = useRef(0);
    const handleEvents = useRealtimeEvents(props);

    useEffect(() => {
        if (!user) return undefined;

        let cancelled = false;

        async function tick() {
            if (document.hidden || cancelled || inFlightRef.current) return;
            if (Date.now() < backoffUntilRef.current) return;
            inFlightRef.current = true;
            try {
                const data = await pollRealtime(cursorsRef.current);
                const cursors = await handleEvents(data);
                if (cursors) {
                    cursorsRef.current = {
                        lastMessageId: cursors.lastMessageId ?? cursorsRef.current.lastMessageId,
                        lastReceiptId: cursors.lastReceiptId ?? cursorsRef.current.lastReceiptId,
                    };
                }
                backoffUntilRef.current = 0;
            } catch (err) {
                const message = err?.message || 'خطا در دریافت بروزرسانی‌ها';
                const isRateLimited = /429|بیش از حد|rate/i.test(message);
                if (isRateLimited) {
                    const jitter = Math.floor(Math.random() * 500);
                    backoffUntilRef.current = Date.now() + POLL_MS + jitter;
                } else {
                    onError?.(message);
                    backoffUntilRef.current = Date.now() + Math.min(POLL_MS * 2, 15000);
                }
            } finally {
                inFlightRef.current = false;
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
