import React from 'react';
import emojiRegex from 'emoji-regex';
import AppleEmoji from '../components/AppleEmoji.jsx';

export function parseMessageBody(text) {
    if (!text) return null;
    const regex = emojiRegex();
    const parts = [];
    let lastIndex = 0;
    let match;
    let keyCounter = 0;
    while ((match = regex.exec(text)) !== null) {
        if (match.index > lastIndex) {
            parts.push(text.substring(lastIndex, match.index));
        }
        const unified = [...match[0]].map((char) => char.codePointAt(0).toString(16)).join('-');
        parts.push(<AppleEmoji key={`emoji-${keyCounter++}`} unified={unified} size={22} />);
        lastIndex = match.index + match[0].length;
    }
    if (lastIndex < text.length) {
        parts.push(text.substring(lastIndex));
    }
    return parts;
}
