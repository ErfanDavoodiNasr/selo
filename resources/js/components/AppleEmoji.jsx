import React from 'react';
import {basePath} from '../lib/config.js';

export default function AppleEmoji({unified, size = 22, className = ''}) {
    if (!unified) return null;
    return (
        <img
            src={`${basePath}/emojis/${unified}.png`}
            alt=""
            className={`Emoji ${className}`.trim()}
            width={size}
            height={size}
            loading="lazy"
            draggable={false}
        />
    );
}
