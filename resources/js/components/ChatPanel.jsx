import React, {useEffect, useRef, useState} from 'react';
import EmojiPicker, {EmojiStyle, Theme} from 'emoji-picker-react';
import Icon from './Icon.jsx';
import MessageBubble from './MessageBubble.jsx';
import {basePath} from '../lib/config.js';
import {chatSubtitle, chatTitle, initials} from '../utils/chat.js';
import {messagePreview} from '../utils/messagePreview.js';

export default function ChatPanel({
                                      chat,
                                      messages,
                                      currentUserId,
                                      draft,
                                      onDraft,
                                      onSend,
                                      loading,
                                      onBack,
                                      onUploadFile,
                                      onSendVoice,
                                      onHeaderClick,
                                      onUserClick,
                                      uploadsInProgress,
                                      onCancelUpload,
                                      replyTarget,
                                      onClearReply,
                                      forwardTarget,
                                      onClearForward,
                                      onMessageAction,
                                      onDeleteChatForMe,
                                      onDeleteChatForEveryone,
                                      onNotify,
                                  }) {
    const bottomRef = useRef(null);
    const fileInputRef = useRef(null);
    const [recording, setRecording] = useState(false);
    const [recSeconds, setRecSeconds] = useState(0);
    const mediaRecorderRef = useRef(null);
    const audioChunksRef = useRef([]);
    const timerRef = useRef(null);
    const [emojiPickerOpen, setEmojiPickerOpen] = useState(false);
    const theme = document.body.dataset.theme === 'dark' ? Theme.DARK : Theme.LIGHT;

    useEffect(() => {
        bottomRef.current?.scrollIntoView({behavior: 'smooth', block: 'end'});
    }, [messages, chat?.id, uploadsInProgress]);

    useEffect(() => {
        if (recording) {
            setRecSeconds(0);
            timerRef.current = window.setInterval(() => {
                setRecSeconds((s) => s + 1);
            }, 1000);
        } else {
            if (timerRef.current) {
                window.clearInterval(timerRef.current);
            }
        }
        return () => {
            if (timerRef.current) window.clearInterval(timerRef.current);
        };
    }, [recording]);

    if (!chat) {
        return (
            <section className="chat-panel welcome-panel">
                <div className="welcome-copy">
                    <div className="brand-mark large">S</div>
                    <h2>SELO</h2>
                    <p>یک گفتگو را از لیست انتخاب کنید یا با جستجوی نام کاربری گفتگوی تازه بسازید.</p>
                </div>
            </section>
        );
    }

    function submit(event) {
        event.preventDefault();
        onSend();
    }

    async function handleFileChange(event) {
        const files = event.target.files;
        if (!files || files.length === 0) return;
        for (let i = 0; i < files.length; i++) {
            await onUploadFile(files[i]);
        }
        if (fileInputRef.current) fileInputRef.current.value = '';
    }

    async function startRecording() {
        try {
            const getMedia = (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) ||
                navigator.getUserMedia ||
                navigator.webkitGetUserMedia ||
                navigator.mozGetUserMedia ||
                navigator.msGetUserMedia;

            if (!getMedia) {
                onNotify?.('مرورگر شما ضبط صدا را پشتیبانی نمی‌کند یا برای استفاده از میکروفون به اتصال امن HTTPS نیاز است.');
                return;
            }

            const stream = navigator.mediaDevices
                ? await navigator.mediaDevices.getUserMedia({audio: true})
                : await new Promise((resolve, reject) => {
                    getMedia.call(navigator, {audio: true}, resolve, reject);
                });

            audioChunksRef.current = [];
            const mediaRecorder = new MediaRecorder(stream);
            mediaRecorderRef.current = mediaRecorder;
            mediaRecorder.ondataavailable = (event) => {
                if (event.data.size > 0) {
                    audioChunksRef.current.push(event.data);
                }
            };
            mediaRecorder.onstop = async () => {
                const audioBlob = new Blob(audioChunksRef.current, {type: 'audio/webm'});
                const file = new File([audioBlob], `voice-${Date.now()}.webm`, {type: 'audio/webm'});
                await onSendVoice(file);
                stream.getTracks().forEach((track) => track.stop());
            };
            mediaRecorder.start();
            setRecording(true);
        } catch (err) {
            onNotify?.('دسترسی به میکروفون امکان‌پذیر نیست. ممکن است نیاز به اتصال امن HTTPS باشد: ' + err.message);
        }
    }

    function stopRecording(send = true) {
        if (!mediaRecorderRef.current) return;
        if (send) {
            mediaRecorderRef.current.stop();
        } else {
            mediaRecorderRef.current.onstop = () => {
            };
            mediaRecorderRef.current.stop();
            mediaRecorderRef.current.stream.getTracks().forEach((track) => track.stop());
        }
        setRecording(false);
    }

    const formatRecTime = (sec) => {
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return `${m}:${s < 10 ? '0' : ''}${s}`;
    };

    const chatAvatarUrl = chat.chat_type === 'group' || chat.chat_type === 'saved'
        ? null
        : (chat.other_photo ? `${basePath}/photo.php?id=${chat.other_photo}&thumb=1` : null);

    return (
        <section className="chat-panel">
            <header className="chat-header">
                <button className="icon-btn back-btn" type="button" onClick={onBack} title="بازگشت">
                    <Icon name="arrow_back"/>
                </button>
                <div className="u-flex-center" onClick={onHeaderClick}>
                    {chatAvatarUrl ? (
                        <img src={chatAvatarUrl} className="avatar u-object-cover" alt={chatTitle(chat)}/>
                    ) : (
                        <div className="avatar">{initials(chatTitle(chat))}</div>
                    )}
                    <div className="chat-meta">
                        <h2>{chatTitle(chat)}</h2>
                        <p>{chatSubtitle(chat)}</p>
                    </div>
                </div>
                {chat.chat_type === 'direct' || chat.chat_type === 'saved' ? (
                    <div className="chat-header-actions">
                        <button className="icon-btn" type="button" title="حذف چت برای من" onClick={onDeleteChatForMe}>
                            <Icon name="delete"/></button>
                        {chat.chat_type !== 'saved' && (
                            <button className="icon-btn danger" type="button" title="حذف چت دو طرفه"
                                    onClick={onDeleteChatForEveryone}><Icon name="delete_forever"/></button>
                        )}
                    </div>
                ) : null}
            </header>

            {chat.pinned_message_id && (
                <div className="pinned-bar">
                    <Icon name="push_pin"/>
                    <span>{chat.pinned_preview || 'پیام پین شده'}</span>
                    <button type="button" className="icon-btn" title="برداشتن پین"
                            onClick={() => onMessageAction('unpin')}><Icon name="close"/></button>
                </div>
            )}

            <div className="messages" role="log" aria-live="polite">
                {messages.map((message) => (
                    <MessageBubble key={message.id || message.client_id} message={message}
                                   currentUserId={currentUserId} chatType={chat.chat_type} onUserClick={onUserClick}
                                   onReply={(m) => onMessageAction('reply', m)}
                                   onForward={(m) => onMessageAction('forward', m)}
                                   onPin={(m) => onMessageAction('pin', m)}
                                   onReact={(m) => onMessageAction('react', m)}
                                   onEdit={(m) => onMessageAction('edit', m)}
                                   onDeleteMe={(m) => onMessageAction('delete-me', m)}
                                   onDeleteAll={(m) => onMessageAction('delete-all', m)}/>
                ))}
                {uploadsInProgress ? uploadsInProgress.map((u) => (
                    <article key={u.id} className="message outgoing upload-bubble">
                        <div className="upload-ring" style={{'--progress': `${u.progress * 3.6}deg`}}><Icon
                            name="cloud_upload"/></div>
                        <div className="upload-copy">
                            <strong>{u.name}</strong>
                            <span>در حال آپلود... {u.progress}%</span>
                            <div className="upload-track">
                                <div className="upload-fill" style={{width: `${u.progress}%`}}/>
                            </div>
                        </div>
                        <button type="button" className="icon-btn danger" title="لغو آپلود"
                                onClick={() => onCancelUpload(u.id)}>
                            <Icon name="close"/>
                        </button>
                    </article>
                )) : null}
                {(replyTarget || forwardTarget) ? (
                    <div className="composer-context">
                        <Icon name={replyTarget ? 'reply' : 'forward'}/>
                        <span>{replyTarget ? 'پاسخ به' : 'فوروارد'}: {messagePreview(replyTarget || forwardTarget)}</span>
                        <button type="button" className="icon-btn"
                                onClick={replyTarget ? onClearReply : onClearForward}><Icon name="close"/></button>
                        {forwardTarget && (
                            <button type="button" className="mini-btn"
                                    onClick={() => onMessageAction('forward-silent', forwardTarget)}>بدون نام
                                فرستنده</button>
                        )}
                    </div>
                ) : null}
                {messages.length === 0 && uploadsInProgress.length === 0 &&
                    <div className="empty-chat">اینجا هنوز پیامی نیست.</div>}
                <div ref={bottomRef}/>
            </div>

            <form className="composer" onSubmit={submit}>
                <input
                    type="file"
                    ref={fileInputRef}
                    onChange={handleFileChange}
                    className="u-hidden"
                    multiple
                />
                <button
                    className="icon-btn"
                    type="button"
                    title="پیوست فایل"
                    disabled={recording}
                    onClick={() => fileInputRef.current?.click()}
                >
                    <Icon name="attach_file"/>
                </button>

                {recording ? (
                    <div className="composer-recording">
                        <div className="recording-indicator">
                            <span className="recording-dot"/>
                            <span>در حال ضبط پیام صوتی ({formatRecTime(recSeconds)})</span>
                        </div>
                        <button type="button" className="icon-btn danger recording-cancel"
                                onClick={() => stopRecording(false)}>
                            <Icon name="delete"/>
                        </button>
                    </div>
                ) : (
                    <textarea
                        value={draft}
                        onChange={(event) => onDraft(event.target.value)}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter' && !event.shiftKey) {
                                event.preventDefault();
                                onSend();
                            }
                        }}
                        rows={1}
                        placeholder="پیام بنویسید..."
                        aria-label="متن پیام"
                    />
                )}

                {draft.trim() === '' ? (
                    recording ? (
                        <button className="send-fab pulse-anim" type="button" onClick={() => stopRecording(true)}
                                title="ارسال پیام صوتی">
                            <Icon name="send"/>
                        </button>
                    ) : (
                        <button className="voice-btn" type="button" onClick={startRecording} title="ضبط صدا">
                            <Icon name="mic"/>
                        </button>
                    )
                ) : (
                    <button className="send-fab" type="submit" disabled={loading} title="ارسال">
                        <Icon name="send"/>
                    </button>
                )}

                <button
                    className={`icon-btn emoji-toggle ${emojiPickerOpen ? 'active' : ''}`}
                    type="button"
                    title="ایموجی"
                    onClick={() => setEmojiPickerOpen((v) => !v)}
                >
                    <Icon name="mood"/>
                </button>

                {emojiPickerOpen && (
                    <div className="emoji-picker-container">
                        <EmojiPicker
                            theme={theme}
                            emojiStyle={EmojiStyle.APPLE}
                            getEmojiUrl={(unified) => `${basePath}/emojis/${unified}.png`}
                            onEmojiClick={(emojiData) => {
                                onDraft(draft + emojiData.emoji);
                            }}
                            searchPlaceHolder="جستجو..."
                        />
                    </div>
                )}
            </form>
        </section>
    );
}
