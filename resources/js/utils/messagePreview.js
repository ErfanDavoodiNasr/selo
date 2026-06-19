export function messagePreview(message) {
    if (!message) return '';
    if (message.body) return message.body;
    const media = message.media || message.attachments?.[0]?.media;
    if (media?.original_name) return media.original_name;
    if (message.type === 'voice') return 'پیام صوتی';
    if (message.type === 'photo') return 'عکس';
    if (message.type === 'video') return 'ویدیو';
    return 'پیام';
}
