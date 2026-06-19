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
        if (!data) return {lastMessageId: 0, lastReceiptId: 0};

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

        return {lastMessageId, lastReceiptId};
    }, [activeChat, setMessages, loadChats, onIncomingMessages, onError]);
}
