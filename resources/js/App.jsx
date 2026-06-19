import React, {useCallback, useEffect, useMemo, useRef, useState} from 'react';
import {apiRequest, apiUrl, csrfToken} from './lib/api.js';
import {isDirectLike} from './utils/chat.js';
import {messagePreview} from './utils/messagePreview.js';
import {collectAckIds} from './utils/messages.js';
import {useRealtimePoll} from './hooks/useRealtimePoll.js';
import {createToast} from './lib/notify.js';
import AuthScreen from './components/AuthScreen.jsx';
import Sidebar from './components/Sidebar.jsx';
import ChatPanel from './components/ChatPanel.jsx';
import SettingsDialog from './components/SettingsDialog.jsx';
import UserProfileDialog from './components/UserProfileDialog.jsx';
import GroupProfileDialog from './components/GroupProfileDialog.jsx';
import Icon from './components/Icon.jsx';

export default function App() {
    const [booting, setBooting] = useState(true);
    const [user, setUser] = useState(null);
    const [userPhotos, setUserPhotos] = useState([]);
    const [chats, setChats] = useState([]);
    const [activeChat, setActiveChat] = useState(null);
    const [messages, setMessages] = useState([]);
    const [draft, setDraft] = useState('');
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState([]);
    const [groupSearchResults, setGroupSearchResults] = useState([]);
    const [toast, setToast] = useState(null);
    const [sending, setSending] = useState(false);
    const [replyTarget, setReplyTarget] = useState(null);
    const [forwardTarget, setForwardTarget] = useState(null);
    const [uploadsInProgress, setUploadsInProgress] = useState([]);
    const uploadXhrsRef = useRef({});
    const [settingsOpen, setSettingsOpen] = useState(false);
    const [targetProfileUserId, setTargetProfileUserId] = useState(null);
    const [groupProfileId, setGroupProfileId] = useState(null);
    const [theme, setTheme] = useState(() => localStorage.getItem('selo-theme') || 'light');

    useEffect(() => {
        document.body.dataset.theme = theme;
        localStorage.setItem('selo-theme', theme);
    }, [theme]);

    const notify = useCallback((message, type = 'error') => {
        const next = createToast(message, type);
        if (next.message) {
            setToast(next);
        } else {
            setToast(null);
        }
    }, []);

    const clearToast = useCallback(() => setToast(null), []);

    const loadMe = useCallback(async () => {
        const response = await apiRequest('/me');
        setUser(response.data.user);
        setUserPhotos(response.data.photos || []);
    }, []);

    const loadChats = useCallback(async () => {
        const response = await apiRequest('/conversations');
        const data = response.data || [];
        setChats(data);
        return data;
    }, []);

    const loadMessages = useCallback(async (chat = activeChat) => {
        if (!chat) return;
        const path = chat.chat_type === 'group' ? `/groups/${chat.id}/messages` : '/messages';
        const response = await apiRequest(path, {
            params: chat.chat_type === 'group' ? {limit: 80} : {conversation_id: chat.id, limit: 80},
        });
        const next = response.data || [];
        setMessages(next);
        const ackIds = collectAckIds(next, user?.id);
        if (ackIds.length) {
            apiRequest('/messages/ack', {method: 'POST', body: {message_ids: ackIds, status: 'seen'}}).catch(() => {});
        }
    }, [activeChat, user?.id]);

    const authenticate = useCallback(async () => {
        await loadMe();
        await loadChats();
        await apiRequest('/unread-count').catch(() => null);
    }, [loadChats, loadMe]);

    const ackIncoming = useCallback((incoming) => {
        const ackIds = collectAckIds(incoming, user?.id);
        if (!ackIds.length) return;
        apiRequest('/messages/ack', {
            method: 'POST',
            body: {message_ids: ackIds, status: 'delivered'},
        }).catch(() => {});
    }, [user?.id]);

    useEffect(() => {
        authenticate()
            .catch(() => setUser(null))
            .finally(() => setBooting(false));
    }, [authenticate]);

    useRealtimePoll({
        user,
        activeChat,
        setMessages,
        loadChats,
        onIncomingMessages: ackIncoming,
        onError: notify,
    });

    useEffect(() => {
        if (!activeChat) return undefined;
        loadMessages(activeChat).catch((err) => notify(err.message));
        return undefined;
    }, [activeChat, loadMessages, notify]);

    useEffect(() => {
        if (!activeChat) return;
        if (isDirectLike(activeChat)) {
            apiRequest('/messages/mark-read', {method: 'POST', body: {conversation_id: activeChat.id}})
                .then(() => loadChats())
                .catch((err) => notify(err.message));
        }
    }, [activeChat, loadChats, notify]);

    useEffect(() => {
        const query = searchQuery.trim();
        if (query.length < 2) {
            setSearchResults([]);
            setGroupSearchResults([]);
            return undefined;
        }
        const timer = window.setTimeout(() => {
            apiRequest('/users/search', {params: {query}})
                .then((response) => setSearchResults(response.data || []))
                .catch(() => setSearchResults([]));
            apiRequest('/groups/search', {params: {query}})
                .then((response) => setGroupSearchResults((response.data || []).filter((group) => !group.is_member)))
                .catch(() => setGroupSearchResults([]));
        }, 250);
        return () => window.clearTimeout(timer);
    }, [searchQuery]);

    const activeChatKey = useMemo(() => activeChat ? `${activeChat.chat_type}-${activeChat.id}` : '', [activeChat]);

    async function startChat(result) {
        notify('');
        clearToast();
        const response = await apiRequest('/conversations', {method: 'POST', body: {user_id: result.id}});
        await loadChats();
        setSearchQuery('');
        setSearchResults([]);
        setGroupSearchResults([]);
        setActiveChat({
            id: response.data.conversation_id,
            chat_type: 'direct',
            other_id: result.id,
            other_name: result.full_name,
            other_username: result.username,
        });
    }

    async function joinGroup(group) {
        notify('');
        const handle = group.public_handle || String(group.id);
        const response = await apiRequest(`/groups/${handle}/join`, {method: 'POST', body: {}});
        const nextChats = await loadChats();
        const joined = nextChats.find((chat) => chat.chat_type === 'group' && Number(chat.id) === Number(response.data.group_id));
        setSearchQuery('');
        setSearchResults([]);
        setGroupSearchResults([]);
        if (joined) setActiveChat(joined);
    }

    async function openSavedMessages() {
        notify('');
        const response = await apiRequest('/conversations/saved', {method: 'POST'});
        const nextChats = await loadChats();
        const saved = nextChats.find((chat) => chat.chat_type === 'saved' && Number(chat.id) === Number(response.data.conversation_id));
        setActiveChat(saved || {
            id: response.data.conversation_id,
            chat_type: 'saved',
            other_id: user.id,
            other_name: 'پیام‌های ذخیره‌شده',
            other_username: 'saved',
            status_text: 'فضای شخصی شما',
        });
    }

    async function handleUploadFile(file) {
        if (!activeChat) return;
        const uploadId = `upload-${Date.now()}-${Math.random()}`;
        setUploadsInProgress((current) => [...current, {id: uploadId, name: file.name, progress: 0}]);

        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            uploadXhrsRef.current[uploadId] = xhr;
            xhr.open('POST', apiUrl('/uploads'));
            const csrf = csrfToken();
            if (csrf) xhr.setRequestHeader('X-CSRF-Token', csrf);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.upload.addEventListener('progress', (event) => {
                if (event.lengthComputable) {
                    const percent = Math.round((event.loaded / event.total) * 100);
                    setUploadsInProgress((current) => current.map((u) => (u.id === uploadId ? {...u, progress: percent} : u)));
                }
            });
            xhr.addEventListener('load', async () => {
                delete uploadXhrsRef.current[uploadId];
                setUploadsInProgress((current) => current.filter((u) => u.id !== uploadId));
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const res = JSON.parse(xhr.responseText);
                        if (res.ok === false) {
                            notify(res.error || 'آپلود ناموفق بود.');
                            reject(new Error(res.error));
                            return;
                        }
                        const mediaData = res.data;
                        const path = activeChat.chat_type === 'group' ? `/groups/${activeChat.id}/messages` : '/messages';
                        await apiRequest(path, {
                            method: 'POST',
                            body: {
                                type: mediaData.type,
                                body: '',
                                media_id: mediaData.media_id,
                                ...(isDirectLike(activeChat) ? {conversation_id: activeChat.id} : {}),
                            },
                        });
                        await loadMessages(activeChat);
                        await loadChats();
                        resolve();
                    } catch (err) {
                        notify(err.message);
                        reject(err);
                    }
                } else {
                    notify('آپلود فایل ناموفق بود.');
                    reject(new Error('Upload failed'));
                }
            });
            xhr.addEventListener('error', () => {
                delete uploadXhrsRef.current[uploadId];
                setUploadsInProgress((current) => current.filter((u) => u.id !== uploadId));
                notify('خطا در شبکه هنگام آپلود.');
                reject(new Error('Network error'));
            });
            xhr.addEventListener('abort', () => {
                delete uploadXhrsRef.current[uploadId];
                setUploadsInProgress((current) => current.filter((u) => u.id !== uploadId));
                resolve();
            });
            const formData = new FormData();
            formData.append('file', file);
            formData.append('type', 'auto');
            xhr.send(formData);
        });
    }

    function cancelUpload(uploadId) {
        uploadXhrsRef.current[uploadId]?.abort();
    }

    async function handleSendVoice(file) {
        if (!activeChat) return;
        setSending(true);
        notify('');
        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', 'voice');
        try {
            const uploadRes = await apiRequest('/uploads', {method: 'POST', body: formData});
            const mediaData = uploadRes.data;
            const optimistic = {
                id: `local-${Date.now()}`,
                client_id: `web-${Date.now()}`,
                sender_id: user.id,
                sender_name: user.full_name,
                body: '',
                type: 'voice',
                media: mediaData,
                created_at: new Date().toISOString(),
            };
            setMessages((current) => [...current, optimistic]);
            const path = activeChat.chat_type === 'group' ? `/groups/${activeChat.id}/messages` : '/messages';
            await apiRequest(path, {
                method: 'POST',
                body: {
                    type: 'voice',
                    body: '',
                    client_id: optimistic.client_id,
                    media_id: mediaData.media_id,
                    ...(replyTarget ? {reply_to_message_id: replyTarget.id} : {}),
                    ...(isDirectLike(activeChat) ? {conversation_id: activeChat.id} : {}),
                },
            });
            setReplyTarget(null);
            await loadMessages(activeChat);
            await loadChats();
        } catch (err) {
            notify(err.message);
            setMessages((current) => current.filter((message) => message.id !== optimistic.id));
        } finally {
            setSending(false);
        }
    }

    async function sendMessage() {
        const body = draft.trim();
        if (!activeChat || !body || sending) return;
        setSending(true);
        notify('');
        const optimistic = {
            id: `local-${Date.now()}`,
            client_id: `web-${Date.now()}`,
            sender_id: user.id,
            sender_name: user.full_name,
            body,
            type: 'text',
            created_at: new Date().toISOString(),
        };
        setMessages((current) => [...current, optimistic]);
        setDraft('');
        try {
            const path = activeChat.chat_type === 'group' ? `/groups/${activeChat.id}/messages` : '/messages';
            await apiRequest(path, {
                method: 'POST',
                body: {
                    type: 'text',
                    body,
                    client_id: optimistic.client_id,
                    ...(replyTarget ? {reply_to_message_id: replyTarget.id} : {}),
                    ...(forwardTarget ? {forwarded_from_message_id: forwardTarget.id} : {}),
                    ...(isDirectLike(activeChat) ? {conversation_id: activeChat.id} : {}),
                },
            });
            setReplyTarget(null);
            setForwardTarget(null);
            await loadMessages(activeChat);
            await loadChats();
        } catch (err) {
            notify(err.message);
            setMessages((current) => current.filter((message) => message.id !== optimistic.id));
            setDraft(body);
        } finally {
            setSending(false);
        }
    }

    async function handleMessageAction(action, message = null) {
        if (!activeChat) return;
        if (action === 'reply') {
            setReplyTarget(message);
            setForwardTarget(null);
            return;
        }
        if (action === 'forward') {
            setForwardTarget(message);
            setReplyTarget(null);
            setDraft(message?.body || '');
            return;
        }
        if (action === 'forward-silent') {
            setForwardTarget(null);
            setDraft(message?.body || '');
            return;
        }
        if (action === 'react') {
            await apiRequest(`/messages/${message.id}/reaction`, {method: 'PUT', body: {emoji: '👍'}});
            await loadMessages(activeChat);
            return;
        }
        if (action === 'edit') {
            const nextBody = window.prompt('متن جدید پیام:', message.body || '');
            if (nextBody === null || nextBody.trim() === '') return;
            await apiRequest('/messages/edit', {method: 'POST', body: {message_id: message.id, body: nextBody.trim()}});
            await loadMessages(activeChat);
            return;
        }
        if (action === 'pin') {
            const preview = messagePreview(message);
            await apiRequest('/conversations/settings', {
                method: 'PATCH',
                body: {
                    chat_type: activeChat.chat_type === 'saved' ? 'direct' : activeChat.chat_type,
                    chat_id: activeChat.id,
                    muted: activeChat.muted,
                    pinned_message_id: message.id,
                    pinned_preview: preview,
                },
            });
            setActiveChat((current) => current ? {...current, pinned_message_id: message.id, pinned_preview: preview} : current);
            await loadChats();
            return;
        }
        if (action === 'unpin') {
            await apiRequest('/conversations/settings', {
                method: 'PATCH',
                body: {
                    chat_type: activeChat.chat_type === 'saved' ? 'direct' : activeChat.chat_type,
                    chat_id: activeChat.id,
                    muted: activeChat.muted,
                    pinned_message_id: null,
                    pinned_preview: '',
                },
            });
            setActiveChat((current) => current ? {...current, pinned_message_id: null, pinned_preview: null} : current);
            await loadChats();
            return;
        }
        if (action === 'delete-me') {
            await apiRequest('/messages/delete-for-me', {method: 'POST', body: {message_id: message.id}});
            await loadMessages(activeChat);
            await loadChats();
            return;
        }
        if (action === 'delete-all') {
            await apiRequest('/messages/delete-for-everyone', {method: 'POST', body: {message_id: message.id}});
            await loadMessages(activeChat);
            await loadChats();
        }
    }

    async function deleteActiveChat(scope) {
        if (!activeChat || !isDirectLike(activeChat)) return;
        const ok = window.confirm(scope === 'everyone' ? 'کل این چت برای هر دو طرف حذف شود؟' : 'این چت فقط برای شما حذف شود؟');
        if (!ok) return;
        const path = scope === 'everyone' ? '/conversations/delete-for-everyone' : '/conversations/delete-for-me';
        await apiRequest(path, {method: 'POST', body: {conversation_id: activeChat.id}});
        setActiveChat(null);
        setMessages([]);
        await loadChats();
    }

    async function logout() {
        await apiRequest('/logout', {method: 'POST'}).catch(() => null);
        setUser(null);
        setChats([]);
        setActiveChat(null);
        setMessages([]);
        setSettingsOpen(false);
    }

    async function handleSettingsUserUpdated(navigateGroupId = null) {
        await loadMe();
        const nextChats = await loadChats();
        if (navigateGroupId) {
            const created = nextChats.find((chat) => chat.chat_type === 'group' && Number(chat.id) === Number(navigateGroupId));
            if (created) setActiveChat(created);
        }
    }

    const handleHeaderClick = () => {
        if (!activeChat) return;
        if (activeChat.chat_type === 'group') {
            setGroupProfileId(activeChat.id);
        } else if (activeChat.chat_type !== 'saved') {
            setTargetProfileUserId(activeChat.other_id);
        }
    };

    if (booting) {
        return (
            <main className="splash">
                <div className="brand-mark large">S</div>
                <span>در حال آماده‌سازی...</span>
            </main>
        );
    }

    if (!user) {
        return <AuthScreen onAuthenticated={authenticate}/>;
    }

    return (
        <div className="messenger-shell" data-active-chat={activeChatKey}>
            <Sidebar
                chats={chats}
                activeChat={activeChat}
                user={user}
                searchQuery={searchQuery}
                searchResults={searchResults}
                groupSearchResults={groupSearchResults}
                onSearch={setSearchQuery}
                onSelectChat={setActiveChat}
                onStartChat={startChat}
                onJoinGroup={(group) => joinGroup(group).catch((err) => notify(err.message))}
                onOpenSettings={() => setSettingsOpen(true)}
                onOpenSaved={() => openSavedMessages().catch((err) => notify(err.message))}
            />
            <ChatPanel
                chat={activeChat}
                messages={messages}
                currentUserId={user.id}
                draft={draft}
                onDraft={setDraft}
                onSend={sendMessage}
                loading={sending}
                onBack={() => setActiveChat(null)}
                onUploadFile={handleUploadFile}
                onCancelUpload={cancelUpload}
                onSendVoice={handleSendVoice}
                onHeaderClick={handleHeaderClick}
                onUserClick={(uid) => setTargetProfileUserId(uid)}
                uploadsInProgress={uploadsInProgress}
                replyTarget={replyTarget}
                onClearReply={() => setReplyTarget(null)}
                forwardTarget={forwardTarget}
                onClearForward={() => setForwardTarget(null)}
                onMessageAction={(action, message) => handleMessageAction(action, message).catch((err) => notify(err.message))}
                onDeleteChatForMe={() => deleteActiveChat('me').catch((err) => notify(err.message))}
                onDeleteChatForEveryone={() => deleteActiveChat('everyone').catch((err) => notify(err.message))}
                onNotify={notify}
            />
            {toast?.message && (
                <div className={`toast ${toast.type === 'success' ? 'toast-success' : ''}`} role="alert">
                    {toast.message}
                    <button type="button" onClick={clearToast}><Icon name="close"/></button>
                </div>
            )}
            {settingsOpen && (
                <SettingsDialog
                    user={user}
                    photos={userPhotos}
                    onClose={() => setSettingsOpen(false)}
                    onUserUpdated={handleSettingsUserUpdated}
                    onLogout={logout}
                    theme={theme}
                    onToggleTheme={() => setTheme((v) => v === 'dark' ? 'light' : 'dark')}
                    onNotify={notify}
                />
            )}
            {targetProfileUserId && (
                <UserProfileDialog userId={targetProfileUserId} onClose={() => setTargetProfileUserId(null)} onNotify={notify}/>
            )}
            {groupProfileId && (
                <GroupProfileDialog
                    groupId={groupProfileId}
                    currentUser={user}
                    onClose={() => setGroupProfileId(null)}
                    onGroupUpdated={loadChats}
                    onNotify={notify}
                />
            )}
        </div>
    );
}
