import React, {useCallback, useEffect, useState} from 'react';
import {apiRequest} from '../lib/api.js';
import Icon from './Icon.jsx';
import {initials} from '../utils/chat.js';

export default function GroupProfileDialog({groupId, currentUser, onClose, onGroupUpdated, onNotify}) {
    const [info, setInfo] = useState(null);
    const [loading, setLoading] = useState(true);
    const [updating, setUpdating] = useState(false);

    const [title, setTitle] = useState('');
    const [description, setDescription] = useState('');
    const [allowInvites, setAllowInvites] = useState(true);
    const [allowPhotos, setAllowPhotos] = useState(true);
    const [allowVideos, setAllowVideos] = useState(true);
    const [allowVoice, setAllowVoice] = useState(true);
    const [allowFiles, setAllowFiles] = useState(true);

    const loadGroup = useCallback(() => {
        if (!groupId) return;
        setLoading(true);
        apiRequest(`/groups/${groupId}`)
            .then((res) => {
                setInfo(res.data);
                setTitle(res.data.group.title);
                setDescription(res.data.group.description || '');
                setAllowInvites(res.data.group.allow_member_invites === 1);
                setAllowPhotos(res.data.group.allow_photos === 1);
                setAllowVideos(res.data.group.allow_videos === 1);
                setAllowVoice(res.data.group.allow_voice === 1);
                setAllowFiles(res.data.group.allow_files === 1);
            })
            .catch((err) => {
                onNotify?.('خطا در بارگذاری اطلاعات گروه: ' + err.message);
            })
            .finally(() => setLoading(false));
    }, [groupId, onNotify]);

    useEffect(() => {
        loadGroup();
    }, [loadGroup]);

    if (!groupId) return null;

    async function handleSaveSettings(event) {
        event.preventDefault();
        setUpdating(true);
        try {
            await apiRequest(`/groups/${groupId}`, {
                method: 'PATCH',
                body: {
                    title,
                    description,
                    allow_member_invites: allowInvites,
                    allow_photos: allowPhotos,
                    allow_videos: allowVideos,
                    allow_voice: allowVoice,
                    allow_files: allowFiles
                }
            });
            onNotify?.('تنظیمات گروه با موفقیت بروزرسانی شد.', 'success');
            onGroupUpdated();
            loadGroup();
        } catch (err) {
            onNotify?.('بروزرسانی گروه ناموفق بود: ' + err.message);
        } finally {
            setUpdating(false);
        }
    }

    const isOwner = info ? Number(info.group.owner_user_id) === Number(currentUser.id) : false;

    return (
        <div className="dialog-backdrop" role="presentation">
            <section className="dialog dialog-wide" role="dialog" aria-modal="true" aria-label="تنظیمات گروه">
                <header>
                    <h2>پروفایل و تنظیمات گروه</h2>
                    <button className="icon-btn" type="button" onClick={onClose}><Icon name="close"/></button>
                </header>
                {loading ? (
                    <div className="u-text-center">در حال دریافت...</div>
                ) : info ? (
                    <div className="profile-card profile-card--scroll">
                        <div className="avatar-carousel avatar-carousel--group">
                            {initials(info.group.title)}
                        </div>

                        <form onSubmit={handleSaveSettings} className="dialog-form">
                            <label>نام گروه
                                <input value={title} onChange={(e) => setTitle(e.target.value)} required
                                       disabled={!isOwner}/>
                            </label>
                            <label>توضیحات گروه
                                <textarea value={description} onChange={(e) => setDescription(e.target.value)}
                                          placeholder="درباره گروه..." disabled={!isOwner}/>
                            </label>

                            <div className="profile-meta-grid profile-meta-grid--compact">
                                <div className="profile-item">
                                    <strong>نوع گروه</strong>
                                    <span>{info.group.privacy_type === 'public' ? 'عمومی' : 'خصوصی'}</span>
                                </div>
                                {info.group.privacy_type === 'public' ? (
                                    <div className="profile-item">
                                        <strong>لینک عمومی</strong>
                                        <span dir="ltr">@{info.group.public_handle}</span>
                                    </div>
                                ) : (
                                    info.invite_token && (
                                        <div className="profile-item invite-block">
                                            <strong>کد دعوت گروه خصوصی</strong>
                                            <code className="profile-code">
                                                {info.invite_token}
                                            </code>
                                            <button type="button" className="tool-btn subtle" onClick={() => {
                                                navigator.clipboard?.writeText(info.invite_token).catch(() => {
                                                });
                                            }}>
                                                <Icon name="content_copy"/> کپی کد دعوت
                                            </button>
                                            <p className="hint">این کد را در بخش «پیوستن به گروه» در تنظیمات وارد
                                                کنید.</p>
                                        </div>
                                    )
                                )}
                            </div>

                            {isOwner && (
                                <div className="u-stack-sm">
                                    <h3>دسترسی و محدودیت‌های اعضا</h3>
                                    <div className="perms-grid">
                                        <label className="perm-toggle">
                                            <span>عکس</span>
                                            <input type="checkbox" checked={allowPhotos}
                                                   onChange={(e) => setAllowPhotos(e.target.checked)}/>
                                        </label>
                                        <label className="perm-toggle">
                                            <span>ویدیو</span>
                                            <input type="checkbox" checked={allowVideos}
                                                   onChange={(e) => setAllowVideos(e.target.checked)}/>
                                        </label>
                                        <label className="perm-toggle">
                                            <span>پیام صوتی</span>
                                            <input type="checkbox" checked={allowVoice}
                                                   onChange={(e) => setAllowVoice(e.target.checked)}/>
                                        </label>
                                        <label className="perm-toggle">
                                            <span>فایل</span>
                                            <input type="checkbox" checked={allowFiles}
                                                   onChange={(e) => setAllowFiles(e.target.checked)}/>
                                        </label>
                                        {info.group.privacy_type === 'public' && (
                                            <label className="perm-toggle perm-toggle--wide">
                                                <span>دعوت دیگران توسط اعضا</span>
                                                <input type="checkbox" checked={allowInvites}
                                                       onChange={(e) => setAllowInvites(e.target.checked)}/>
                                            </label>
                                        )}
                                    </div>
                                    <button className="primary-btn" type="submit" disabled={updating}>
                                        {updating ? 'در حال ذخیره...' : 'ذخیره تنظیمات گروه'}
                                    </button>
                                </div>
                            )}
                        </form>

                        <div>
                            <h3>لیست اعضا
                                ({info.group.members_count || 0} عضو، {info.group.online_count || 0} آنلاین)</h3>
                            <div className="members-list">
                                {info.members.map((m) => (
                                    <div key={m.id} className="member-row">
                                        <div className="member-info">
                                            <span className={m.is_online ? 'member-online-dot' : 'member-offline-dot'}/>
                                            <strong>{m.full_name}</strong>
                                            <small className="member-username">@{m.username}</small>
                                        </div>
                                        <span className="member-role">
                                            {m.role === 'owner' ? 'مالک' : 'عضو'}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {info.is_member && !isOwner && (
                            <div className="u-stack-sm" style={{marginTop: '1rem'}}>
                                <button
                                    type="button"
                                    className="tool-btn"
                                    disabled={updating}
                                    onClick={async () => {
                                        if (!window.confirm('از گروه خارج می‌شوید؟')) return;
                                        setUpdating(true);
                                        try {
                                            await apiRequest(`/groups/${groupId}/leave`, {method: 'POST', body: {}});
                                            onNotify?.('از گروه خارج شدید.', 'success');
                                            onGroupUpdated?.();
                                            onClose?.();
                                        } catch (err) {
                                            onNotify?.('خروج از گروه ناموفق بود: ' + err.message);
                                        } finally {
                                            setUpdating(false);
                                        }
                                    }}
                                >
                                    ترک گروه
                                </button>
                            </div>
                        )}
                    </div>
                ) : (
                    <div>اطلاعات گروه یافت نشد.</div>
                )}
            </section>
        </div>
    );
}
