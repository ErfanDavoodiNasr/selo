export function messageBelongsToChat(message, chat) {
    if (!message || !chat) return false;
    if (chat.chat_type === 'group') {
        return Number(message.group_id) === Number(chat.id);
    }
    return Number(message.conversation_id) === Number(chat.id);
}

export function mergeMessages(current, incoming) {
    const map = new Map();
    for (const message of current) {
        const key = message.client_id ? `c:${message.client_id}` : `i:${message.id}`;
        map.set(key, message);
    }
    for (const message of incoming) {
        map.set(`i:${message.id}`, message);
        if (message.client_id) {
            map.delete(`c:${message.client_id}`);
        }
    }
    return [...map.values()].sort((a, b) => {
        const aId = String(a.id).startsWith('local-') ? Number.MAX_SAFE_INTEGER : Number(a.id);
        const bId = String(b.id).startsWith('local-') ? Number.MAX_SAFE_INTEGER : Number(b.id);
        return aId - bId;
    });
}

export function collectAckIds(messages, currentUserId) {
    return messages
        .filter((message) => Number(message.sender_id) !== Number(currentUserId))
        .filter((message) => typeof message.id === 'number' || /^\d+$/.test(String(message.id)))
        .map((message) => Number(message.id));
}
