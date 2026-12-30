import React, {useEffect, useRef, useState} from 'react';
import emojiRegex from 'emoji-regex';
import Icon from './Icon.jsx';
import {apiUrl} from '../lib/api.js';
import {formatTime} from '../utils/chat.js';
import {parseMessageBody} from '../utils/messageBody.jsx';

export default function MessageBubble({
                                          message,
                                          currentUserId,
                                          chatType,
                                          onUserClick,
                                          onReply,
                                          onForward,
                                          onPin,
                                          onReact,
                                          onEdit,
                                          onDeleteMe,
                                          onDeleteAll
                                      }) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [menuAbove, setMenuAbove] = useState(false);
    const triggerRef = useRef(null);
    const mine = Number(message.sender_id) === Number(currentUserId);
    const media = message.media || message.attachments?.[0]?.media;
    const canDeleteForEveryone = mine && chatType !== 'saved';
    const menuId = `message-menu-${message.id || message.client_id || 'draft'}`;

    function run(action) {
        setMenuOpen(false);
        action(message);
    }

    function toggleMenu() {
        if (!menuOpen && triggerRef.current) {
            const rect = triggerRef.current.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            setMenuAbove(spaceBelow < 280);
        }
        setMenuOpen((v) => !v);
    }

    // Close menu on outside click
    useEffect(() => {
        if (!menuOpen) return;

        function handleClick(e) {
            if (triggerRef.current && !triggerRef.current.parentElement.contains(e.target)) {
                setMenuOpen(false);
            }
        }

        document.addEventListener('pointerdown', handleClick);
        return () => document.removeEventListener('pointerdown', handleClick);
    }, [menuOpen]);

    useEffect(() => {
        if (!menuOpen) return undefined;

        function handleEscape(event) {
            if (event.key === 'Escape') setMenuOpen(false);
        }

        document.addEventListener('keydown', handleEscape);
        return () => document.removeEventListener('keydown', handleEscape);
    }, [menuOpen]);

    // Check if body is ONLY emojis
    const isOnlyEmojis = message.body && message.body.replace(emojiRegex(), '').trim() === '';

    return (
        <article className={`message ${mine ? 'outgoing' : 'incoming'} ${isOnlyEmojis ? 'only-emojis' : ''}`}>
            <button ref={triggerRef} type="button" className="message-menu-trigger" title="گزینه‌های پیام"
                    aria-label="گزینه‌های پیام" aria-haspopup="menu" aria-expanded={menuOpen}
                    aria-controls={menuOpen ? menuId : undefined} onClick={toggleMenu}>
                <Icon name="more_vert"/>
            </button>
            {menuOpen && (
                <div id={menuId} className={`message-menu ${menuAbove ? 'menu-above' : ''}`} role="menu" aria-label="گزینه‌های پیام">
                    <button type="button" role="menuitem" onClick={() => run(onReply)}><Icon
                        name="reply"/><span>ریپلای</span></button>
                    <button type="button" role="menuitem" onClick={() => run(onPin)}><Icon name="push_pin"/><span>پین پیام</span>
                    </button>
                    <button type="button" role="menuitem" onClick={() => run(onForward)}><Icon
                        name="forward"/><span>فوروارد</span></button>
                    <button type="button" role="menuitem" onClick={() => run(onReact)}><Icon
                        name="add_reaction"/><span>واکنش</span></button>
                    {mine && message.body && (
                        <button type="button" role="menuitem" onClick={() => run(onEdit)}><Icon
                            name="edit"/><span>ویرایش</span></button>
                    )}
                    {message.body && (
                        <button type="button" role="menuitem" onClick={() => {
                            setMenuOpen(false);
                            navigator.clipboard?.writeText(message.body);
                        }}>
                            <Icon name="content_copy"/><span>کپی متن</span>
                        </button>
                    )}
                    <button type="button" role="menuitem" onClick={() => run(onDeleteMe)}><Icon name="delete"/><span>حذف برای من</span>
                    </button>
                    {canDeleteForEveryone && (
                        <button type="button" role="menuitem" className="danger" onClick={() => run(onDeleteAll)}>
                            <Icon name="delete_forever"/><span>حذف برای همه</span>
                        </button>
                    )}
                </div>
            )}
            {!mine && (
                <button className="sender-name u-cursor-pointer" type="button" onClick={() => onUserClick(message.sender_id)}>
                    {message.sender_name}
                </button>
            )}
            {message.forwarded_from_message_id && message.forwarded_from_sender_name && (
                <div className="forward-preview">فوروارد شده از {message.forwarded_from_sender_name}</div>
            )}
            {message.reply_id && <div className="reply-preview">پاسخ
                به: {message.reply_body || message.reply_media_name || 'پیام'}</div>}
            {media && (
                <div className="media-wrap">
                    {media.type === 'photo' && (
                        <img
                            className="message-image"
                            src={apiUrl(`/media/${media.id}`)}
                            alt={media.original_name}
                            onClick={() => window.open(apiUrl(`/media/${media.id}`), '_blank', 'noopener,noreferrer')}
                        />
                    )}
                    {media.type === 'video' && (
                        <video
                            className="message-video"
                            src={apiUrl(`/media/${media.id}`)}
                            controls
                        />
                    )}
                    {media.type === 'voice' && (
                        <audio
                            className="message-audio"
                            src={apiUrl(`/media/${media.id}`)}
                            controls
                        />
                    )}
                    {media.type !== 'photo' && media.type !== 'video' && media.type !== 'voice' && (
                        <a className="media-chip" href={apiUrl(`/media/${media.id}`)} target="_blank" rel="noreferrer">
                            <Icon name="attach_file"/>
                            {media.original_name || 'پیوست'}
                        </a>
                    )}
                </div>
            )}
            {message.body && <p className={isOnlyEmojis ? 'jumbo-emoji' : ''}>{parseMessageBody(message.body)}</p>}
            {Array.isArray(message.reactions) && message.reactions.length > 0 && (
                <div className="message-reactions">
                    {message.reactions.map((reaction) => (
                        <span key={`${message.id}-${reaction.emoji}-${reaction.count}`} className="reaction-chip">
                            {reaction.emoji} {reaction.count}
                        </span>
                    ))}
                </div>
            )}
            <time>{formatTime(message.created_at)}</time>
        </article>
    );
}
