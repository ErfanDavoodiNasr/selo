export function formatTime(value) {
    if (!value) return '';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '';
    return new Intl.DateTimeFormat('fa-IR', {hour: '2-digit', minute: '2-digit'}).format(date);
}

export function initials(name = '?') {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase() || '?';
}

export function chatTitle(chat) {
    if (chat?.chat_type === 'saved') return 'پیام‌های ذخیره‌شده';
    return chat?.chat_type === 'group' ? chat.title : chat?.other_name || 'گفتگو';
}

export function chatSubtitle(chat) {
    if (!chat) return 'یک گفتگو را انتخاب کنید';
    if (chat.chat_type === 'saved') return 'فضای شخصی شما';
    if (chat.chat_type === 'group') {
        const onlineStr = chat.online_count > 0 ? ` (${chat.online_count} آنلاین)` : '';
        return `${chat.members_count || 0} عضو${onlineStr}`;
    }
    return chat.status_text || `@${chat.other_username}`;
}

export function isDirectLike(chat) {
    return chat?.chat_type === 'direct' || chat?.chat_type === 'saved';
}
