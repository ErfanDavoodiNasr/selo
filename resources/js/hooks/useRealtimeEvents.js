import {useCallback} from 'react';
import {mergeMessages, messageBelongsToChat} from '../utils/messages.js';

export function useRealtimeEvents({
                                      activeChat,
                                      setMessages,
                                      loadChats,
                                      onIncomingMessages,
                                      onError,
                                  }) {
    return useCallback(async (data) => {
        if (!data) {
            return null;
        }

        const lastMessageId = data.last_message_id ?? 0;
        const lastReceiptId = data.last_receipt_id ?? 0;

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

        if (data.receipts?.length && activeChat) {
            const receiptMap = new Map();
            data.receipts.forEach((receipt) => {
                const messageId = Number(receipt.message_id || receipt.id || 0);
                if (!messageId) return;
                const status = receipt.status;
                if (!status) return;
                const prev = receiptMap.get(messageId);
                if (!prev || (prev === 'delivered' && status === 'seen')) {
                    receiptMap.set(messageId, status);
                }
            });
            if (receiptMap.size) {
                setMessages((current) => current.map((message) => {
                    const nextStatus = receiptMap.get(Number(message.id));
                    if (!nextStatus) return message;
                    if (message.status === 'seen') return message;
                    if (message.status === nextStatus) return message;
                    if (message.status === 'seen' && nextStatus === 'delivered') return message;
                    return {...message, status: nextStatus};
                }));
            }
        }

        return {lastMessageId, lastReceiptId};
    }, [activeChat, setMessages, loadChats, onIncomingMessages, onError]);
}
