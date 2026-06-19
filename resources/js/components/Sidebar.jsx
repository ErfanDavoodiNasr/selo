import React, {useState} from 'react';
import Icon from './Icon.jsx';
import {basePath} from '../lib/config.js';
import {chatSubtitle, chatTitle, formatTime, initials} from '../utils/chat.js';

export default function Sidebar({
                                    chats,
                                    activeChat,
                                    user,
                                    searchQuery,
                                    searchResults,
                                    groupSearchResults,
                                    onSearch,
                                    onSelectChat,
                                    onStartChat,
                                    onJoinGroup,
                                    onOpenSettings,
                                    onOpenSaved,
                                }) {
    const [filter, setFilter] = useState('all');
    const visibleChats = chats.filter((chat) => {
        if (filter === 'direct') return chat.chat_type === 'direct' || chat.chat_type === 'saved';
        if (filter === 'group') return chat.chat_type === 'group';
        return true;
    });
    const activePhotoUrl = user?.active_photo_id
        ? `${basePath}/photo.php?id=${user.active_photo_id}&thumb=1`
        : null;

    return (
        <aside className="sidebar">
            <header className="sidebar-header">
                <button className="icon-btn" type="button" title="تنظیمات" onClick={onOpenSettings}>
                    <Icon name="settings"/>
                </button>
                <div className="account-chip account-chip--clickable" onClick={onOpenSettings}>
                    {activePhotoUrl ? (
                        <img src={activePhotoUrl} className="avatar u-object-cover" alt="پروفایل"/>
                    ) : (
                        <div className="avatar">{initials(user?.full_name)}</div>
                    )}
                    <div>
                        <strong>{user?.full_name || 'SELO'}</strong>
                        <span>@{user?.username || 'user'}</span>
                    </div>
                </div>
            </header>

            <div className="sidebar-tools">
                <div className="search-box">
                    <Icon name="search"/>
                    <input value={searchQuery} onChange={(event) => onSearch(event.target.value)}
                           placeholder="جستجوی کاربر یا گروه عمومی..."/>
                </div>
            </div>

            <div className="chat-filters">
                <button type="button" className={filter === 'all' ? 'active' : ''} onClick={() => setFilter('all')}>همه
                    چت‌ها
                </button>
                <button type="button" className={filter === 'direct' ? 'active' : ''}
                        onClick={() => setFilter('direct')}>خصوصی
                </button>
                <button type="button" className={filter === 'group' ? 'active' : ''}
                        onClick={() => setFilter('group')}>گروه‌ها
                </button>
            </div>

            {groupSearchResults.length > 0 && (
                <div className="search-results">
                    <div className="hint search-hint">گروه‌های عمومی</div>
                    {groupSearchResults.map((group) => (
                        <button key={`group-${group.id}`} type="button" onClick={() => onJoinGroup(group)}>
                            <span className="avatar small u-icon-blue"><Icon name="groups"/></span>
                            <span>{group.title}</span>
                            <small dir="ltr">@{group.public_handle}</small>
                        </button>
                    ))}
                </div>
            )}

            {searchResults.length > 0 && (
                <div className="search-results">
                    {searchResults.map((result) => {
                        const avatarUrl = result.active_photo_id
                            ? `${basePath}/photo.php?id=${result.active_photo_id}&thumb=1`
                            : null;
                        return (
                            <button key={result.id} type="button" onClick={() => onStartChat(result)}>
                                {avatarUrl ? (
                                    <img src={avatarUrl} className="avatar small u-object-cover"
                                         alt="پروفایل"/>
                                ) : (
                                    <span className="avatar small">{initials(result.full_name)}</span>
                                )}
                                <span>
                                    <strong>{result.full_name}</strong>
                                    <small>@{result.username}</small>
                                </span>
                            </button>
                        );
                    })}
                </div>
            )}

            <div className="chat-list" role="listbox" aria-label="گفتگوها">
                {visibleChats.filter(c => c.chat_type === 'saved').length === 0 && (filter === 'all' || filter === 'direct') && (
                    <button type="button" className="chat-item" onClick={onOpenSaved}>
                        <span className="avatar u-icon-blue"><Icon name="bookmark"/></span>
                        <span className="chat-copy">
                            <span className="chat-row"><strong>پیام‌های ذخیره‌شده</strong></span>
                            <span className="chat-row muted"><span>یادداشت‌ها و فایل‌های شخصی</span></span>
                        </span>
                    </button>
                )}
                {visibleChats.map((chat) => {
                    const avatarUrl = chat.chat_type === 'group' || chat.chat_type === 'saved'
                        ? null
                        : (chat.other_photo ? `${basePath}/photo.php?id=${chat.other_photo}&thumb=1` : null);

                    return (
                        <button
                            key={`${chat.chat_type}-${chat.id}`}
                            type="button"
                            className={`chat-item ${activeChat?.id === chat.id && activeChat?.chat_type === chat.chat_type ? 'active' : ''}`}
                            onClick={() => onSelectChat(chat)}
                        >
                            {avatarUrl ? (
                                <img src={avatarUrl} className="avatar u-object-cover"
                                     alt={chatTitle(chat)}/>
                            ) : (
                                <span className="avatar">{initials(chatTitle(chat))}</span>
                            )}
                            <span className="chat-copy">
                              <span className="chat-row">
                                <strong>{chatTitle(chat)}</strong>
                                <small>{formatTime(chat.last_message_at)}</small>
                              </span>
                              <span className="chat-row muted">
                                <span>{chat.last_preview || chatSubtitle(chat)}</span>
                                  {chat.unread_count > 0 && <b>{chat.unread_count}</b>}
                              </span>
                            </span>
                        </button>
                    );
                })}
                {visibleChats.length === 0 && <div className="empty-list">هنوز گفتگویی ندارید.</div>}
            </div>
        </aside>
    );
}
