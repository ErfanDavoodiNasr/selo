import React, {useCallback, useEffect, useState} from 'react';
import {apiRequest} from '../lib/api.js';
import Icon from './Icon.jsx';
import {initials} from '../utils/chat.js';

export default function GroupProfileDialog({groupId, currentUser, onClose, onGroupUpdated}) {
    const [info, setInfo] = useState(null);
    const [loading, setLoading] = useState(true);
    const [updating, setUpdating] = useState(false);

    // Edit states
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
                alert('خطا در بارگذاری اطلاعات گروه: ' + err.message);
            })
            .finally(() => setLoading(false));
    }, [groupId]);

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
            alert('تنظیمات گروه با موفقیت بروزرسانی شد.');
            onGroupUpdated();
            loadGroup();
        } catch (err) {
            alert('بروزرسانی گروه ناموفق بود: ' + err.message);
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
                    <div style={{textAlign: 'center', padding: '24px'}}>در حال دریافت...</div>
                ) : info ? (
                    <div className="profile-card" style={{maxHeight: '80vh', overflowY: 'auto'}}>
                        <div className="avatar-carousel" style={{
                            background: 'linear-gradient(135deg, #52a8f7, #2478c8)',
                            display: 'grid',
                            placeItems: 'center',
                            color: '#fff',
                            fontSize: '4rem',
                            height: '120px',
                            borderRadius: '8px'
                        }}>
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

                            <div className="profile-meta-grid" style={{padding: '12px', gap: '6px'}}>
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
                                        <div className="profile-item"
                                             style={{flexDirection: 'column', alignItems: 'flex-start', gap: '4px'}}>
                                            <strong>کد دعوت گروه خصوصی</strong>
                                            <code style={{
                                                background: 'var(--panel)',
                                                padding: '6px',
                                                borderRadius: '4px',
                                                width: '100%',
                                                wordBreak: 'break-all',
                                                dir: 'ltr',
                                                textAlign: 'left'
                                            }}>
                                                {info.invite_token}
                                            </code>
                                            <button type="button" className="tool-btn subtle" onClick={() => {
                                                navigator.clipboard?.writeText(info.invite_token).catch(() => {});
                                            }}>
                                                <Icon name="content_copy"/> کپی کد دعوت
                                            </button>
                                            <p className="hint">این کد را در بخش «پیوستن به گروه» در تنظیمات وارد کنید.</p>
                                        </div>
                                    )
                                )}
                            </div>

                            {isOwner && (
                                <div style={{display: 'grid', gap: '10px'}}>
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
                                            <label className="perm-toggle" style={{gridColumn: 'span 2'}}>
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
                                            <small style={{color: 'var(--muted)'}}>@{m.username}</small>
                                        </div>
                                        <span style={{fontSize: '12px', color: 'var(--muted)', fontWeight: 'bold'}}>
                                            {m.role === 'owner' ? 'مالک' : 'عضو'}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                ) : (
                    <div>اطلاعات گروه یافت نشد.</div>
                )}
            </section>
        </div>
    );
}
