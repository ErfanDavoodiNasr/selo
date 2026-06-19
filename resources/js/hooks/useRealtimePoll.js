import {useEffect, useRef} from 'react';
import {pollRealtime} from '../lib/realtime.js';
import {config} from '../lib/config.js';
import {mergeMessages, messageBelongsToChat} from '../utils/messages.js';

const POLL_MS = Number(config.realtime?.poll_interval_ms) || 3500;
const CHAT_REFRESH_MS = 15000;

export function useRealtimePoll({
                                    user,
                                    activeChat,
                                    setMessages,
                                    loadChats,
                                    onIncomingMessages,
                                    onError,
                                }) {
    const cursorsRef = useRef({lastMessageId: 0, lastReceiptId: 0});

    useEffect(() => {
        if (!user) return undefined;

        let cancelled = false;

        async function tick() {
            if (document.hidden || cancelled) return;
            try {
                const data = await pollRealtime(cursorsRef.current);
                cursorsRef.current = {
                    lastMessageId: data.last_message_id ?? cursorsRef.current.lastMessageId,
                    lastReceiptId: data.last_receipt_id ?? cursorsRef.current.lastReceiptId,
                };
                if (data.messages?.length) {
                    onIncomingMessages?.(data.messages);
                    if (activeChat) {
                        const relevant = data.messages.filter((message) => messageBelongsToChat(message, activeChat));
                        if (relevant.length) {
                            setMessages((current) => mergeMessages(current, relevant));
                        }
                    }
                    try {
                        await loadChats();
                    } catch (err) {
                        onError?.(err.message || 'خطا در بروزرسانی فهرست گفتگوها');
                    }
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
    }, [user, activeChat, setMessages, loadChats, onIncomingMessages, onError]);
}
