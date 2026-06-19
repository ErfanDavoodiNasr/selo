import React from 'react';
import {useMessenger} from './hooks/useMessenger.js';
import AuthScreen from './components/AuthScreen.jsx';
import Sidebar from './components/Sidebar.jsx';
import ChatPanel from './components/ChatPanel.jsx';
import SettingsDialog from './components/SettingsDialog.jsx';
import UserProfileDialog from './components/UserProfileDialog.jsx';
import GroupProfileDialog from './components/GroupProfileDialog.jsx';
import Icon from './components/Icon.jsx';

export default function App() {
    const messenger = useMessenger();

    if (messenger.booting) {
        return (
            <main className="splash">
                <div className="brand-mark large">S</div>
                <span>در حال آماده‌سازی...</span>
            </main>
        );
    }

    if (!messenger.user) {
        return <AuthScreen onAuthenticated={messenger.authenticate}/>;
    }

    return (
        <div className="messenger-shell" data-active-chat={messenger.activeChatKey}>
            <Sidebar
                chats={messenger.chats}
                activeChat={messenger.activeChat}
                user={messenger.user}
                searchQuery={messenger.searchQuery}
                searchResults={messenger.searchResults}
                groupSearchResults={messenger.groupSearchResults}
                onSearch={messenger.setSearchQuery}
                onSelectChat={messenger.setActiveChat}
                onStartChat={messenger.startChat}
                onJoinGroup={(group) => messenger.joinGroup(group).catch((err) => messenger.notify(err.message))}
                onOpenSettings={() => messenger.setSettingsOpen(true)}
                onOpenSaved={() => messenger.openSavedMessages().catch((err) => messenger.notify(err.message))}
            />
            <ChatPanel
                chat={messenger.activeChat}
                messages={messenger.messages}
                currentUserId={messenger.user.id}
                draft={messenger.draft}
                onDraft={messenger.setDraft}
                onSend={messenger.sendMessage}
                loading={messenger.sending}
                onBack={() => messenger.setActiveChat(null)}
                onUploadFile={messenger.handleUploadFile}
                onCancelUpload={messenger.cancelUpload}
                onSendVoice={messenger.handleSendVoice}
                onHeaderClick={messenger.handleHeaderClick}
                onUserClick={(uid) => messenger.setTargetProfileUserId(uid)}
                uploadsInProgress={messenger.uploadsInProgress}
                replyTarget={messenger.replyTarget}
                onClearReply={() => messenger.setReplyTarget(null)}
                forwardTarget={messenger.forwardTarget}
                onClearForward={() => messenger.setForwardTarget(null)}
                onMessageAction={(action, message) => messenger.handleMessageAction(action, message).catch((err) => messenger.notify(err.message))}
                onDeleteChatForMe={() => messenger.deleteActiveChat('me').catch((err) => messenger.notify(err.message))}
                onDeleteChatForEveryone={() => messenger.deleteActiveChat('everyone').catch((err) => messenger.notify(err.message))}
                onNotify={messenger.notify}
            />
            {messenger.toast?.message && (
                <div className={`toast ${messenger.toast.type === 'success' ? 'toast-success' : ''}`} role="alert">
                    {messenger.toast.message}
                    <button type="button" onClick={messenger.clearToast}><Icon name="close"/></button>
                </div>
            )}
            {messenger.settingsOpen && (
                <SettingsDialog
                    user={messenger.user}
                    photos={messenger.userPhotos}
                    onClose={() => messenger.setSettingsOpen(false)}
                    onUserUpdated={messenger.handleSettingsUserUpdated}
                    onLogout={messenger.logout}
                    theme={messenger.theme}
                    onToggleTheme={() => messenger.setTheme((v) => v === 'dark' ? 'light' : 'dark')}
                    onNotify={messenger.notify}
                />
            )}
            {messenger.targetProfileUserId && (
                <UserProfileDialog
                    userId={messenger.targetProfileUserId}
                    onClose={() => messenger.setTargetProfileUserId(null)}
                    onNotify={messenger.notify}
                />
            )}
            {messenger.groupProfileId && (
                <GroupProfileDialog
                    groupId={messenger.groupProfileId}
                    currentUser={messenger.user}
                    onClose={() => messenger.setGroupProfileId(null)}
                    onGroupUpdated={messenger.loadChats}
                    onNotify={messenger.notify}
                />
            )}
        </div>
    );
}
