export function unifiedToEmoji(unified) {
    if (!unified) return '';
    return unified
        .split('-')
        .map((part) => String.fromCodePoint(parseInt(part, 16)))
        .join('');
}

export function emojiToUnified(value) {
    if (!value) return '';
    return [...value].map((char) => char.codePointAt(0).toString(16)).join('-');
}

export function filterUnifiedList(list, query) {
    const trimmed = query.trim();
    if (!trimmed) return list;

    const fromEmoji = emojiToUnified(trimmed);
    if (fromEmoji) {
        const exact = list.filter((unified) => unified === fromEmoji);
        if (exact.length) return exact;
        return list.filter((unified) => unified.includes(fromEmoji));
    }

    const hex = trimmed.toLowerCase().replace(/[^a-f0-9]/g, '');
    if (hex.length >= 2) {
        return list.filter((unified) => unified.replace(/-/g, '').includes(hex));
    }

    return list;
}
