import React, {useMemo, useState} from 'react';
import manifest from '../data/emoji-manifest.json';
import AppleEmoji from './AppleEmoji.jsx';
import {emojiToUnified, filterUnifiedList, unifiedToEmoji} from '../utils/emoji.js';

const FREQUENT = ['👍', '❤️', '😂', '😊', '😢', '🔥', '👏', '🙏', '😍', '🎉', '✅', '❌', '😘', '🤔', '💯'];

const ALL_UNIFIED = manifest.unified || [];

export default function LocalEmojiPicker({onSelect, searchPlaceholder = 'جستجو با ایموجی یا کد...'}) {
    const [query, setQuery] = useState('');

    const frequentUnified = useMemo(() => {
        const available = new Set(ALL_UNIFIED);
        return FREQUENT
            .map((emoji) => emojiToUnified(emoji))
            .filter((unified) => available.has(unified));
    }, []);

    const visible = useMemo(() => {
        const filtered = filterUnifiedList(ALL_UNIFIED, query);
        return query.trim() ? filtered : ALL_UNIFIED;
    }, [query]);

    function pick(unified) {
        onSelect(unifiedToEmoji(unified));
    }

    return (
        <div className="local-emoji-picker" role="dialog" aria-label="انتخاب ایموجی">
            <div className="local-emoji-picker__search">
                <input
                    type="search"
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder={searchPlaceholder}
                    aria-label="جستجوی ایموجی"
                />
            </div>

            {!query.trim() && frequentUnified.length > 0 && (
                <div className="local-emoji-picker__section">
                    <div className="local-emoji-picker__label">پرکاربرد</div>
                    <div className="local-emoji-picker__row">
                        {frequentUnified.map((unified) => (
                            <button
                                key={`freq-${unified}`}
                                type="button"
                                className="local-emoji-picker__btn"
                                title={unifiedToEmoji(unified)}
                                onClick={() => pick(unified)}
                            >
                                <AppleEmoji unified={unified} size={28}/>
                            </button>
                        ))}
                    </div>
                </div>
            )}

            <div className="local-emoji-picker__grid" role="listbox" aria-label="فهرست ایموجی‌ها">
                {visible.length === 0 ? (
                    <div className="local-emoji-picker__empty">ایموجی‌ای پیدا نشد.</div>
                ) : visible.map((unified) => (
                    <button
                        key={unified}
                        type="button"
                        className="local-emoji-picker__btn"
                        title={unifiedToEmoji(unified)}
                        onClick={() => pick(unified)}
                    >
                        <AppleEmoji unified={unified} size={28}/>
                    </button>
                ))}
            </div>
        </div>
    );
}
