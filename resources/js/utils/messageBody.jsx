import React from 'react';
import {Emoji, EmojiStyle} from 'emoji-picker-react';
import emojiRegex from 'emoji-regex';
import {basePath} from '../lib/config.js';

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
        // Handle complex emoji unified string
        let unified = [...match[0]].map(c => c.codePointAt(0).toString(16)).join('-');
        parts.push(
            <Emoji key={`emoji-${keyCounter++}`} unified={unified} emojiStyle={EmojiStyle.APPLE} size={22}
                   getEmojiUrl={(unified) => `${basePath}/emojis/${unified}.png`}/>
        );
        lastIndex = match.index + match[0].length;
    }
    if (lastIndex < text.length) {
        parts.push(text.substring(lastIndex));
    }
    return parts;
}
