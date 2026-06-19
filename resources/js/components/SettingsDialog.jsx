import React, {useState} from 'react';
import {apiRequest, apiUrl} from '../lib/api.js';
import Icon from './Icon.jsx';
import PhotoCarousel from './PhotoCarousel.jsx';
import {generateStrongPassword} from '../utils/password.js';

export default function SettingsDialog({user, photos, onClose, onUserUpdated, onLogout, theme, onToggleTheme}) {
    const [tab, setTab] = useState('profile');

    // Profile Info States
    const [fullName, setFullName] = useState(user?.full_name || '');
    const [username, setUsername] = useState(user?.username || '');
    const [email, setEmail] = useState(user?.email || '');
    const [phone, setPhone] = useState(user?.phone || '');
    const [bio, setBio] = useState(user?.bio || '');
    const [password, setPassword] = useState('');
    const [generatedPassword, setGeneratedPassword] = useState('');
    const [passwordSaved, setPasswordSaved] = useState(false);
    const [saving, setSaving] = useState(false);

    // Group Creation States
    const [groupTitle, setGroupTitle] = useState('');
    const [groupPrivacy, setGroupPrivacy] = useState('private');
    const [groupHandle, setGroupHandle] = useState('');
    const [creatingGroup, setCreatingGroup] = useState(false);
    const [inviteToken, setInviteToken] = useState('');
    const [joiningGroup, setJoiningGroup] = useState(false);

    // Last seen privacy state
    const [lastSeenPrivacy, setLastSeenPrivacy] = useState(user?.last_seen_privacy || 'everyone');

    async function handleSaveProfile(event) {
        event.preventDefault();
        if (generatedPassword && password === generatedPassword && !passwordSaved) {
            alert('قبل از تغییر رمز عبور تایید کنید که رمز تولید شده را ذخیره کرده‌اید.');
            return;
        }
        setSaving(true);
        try {
            await apiRequest('/me', {
                method: 'POST',
                body: {
                    full_name: fullName,
                    username,
                    email,
                    phone,
                    bio,
                    password: password !== '' ? password : undefined
                }
            });
            setPassword('');
            setGeneratedPassword('');
            setPasswordSaved(false);
            alert('اطلاعات کاربری با موفقیت بروزرسانی شد.');
            onUserUpdated();
        } catch (err) {
            alert('بروزرسانی اطلاعات ناموفق بود: ' + err.message);
        } finally {
            setSaving(false);
        }
    }

    function makeSettingsPassword() {
        const nextPassword = generateStrongPassword();
        setPassword(nextPassword);
        setGeneratedPassword(nextPassword);
        setPasswordSaved(false);
    }

    async function handleSavePrivacy(event) {
        event.preventDefault();
        setSaving(true);
        try {
            await apiRequest('/me/settings', {
                method: 'PATCH',
                body: {
                    last_seen_privacy: lastSeenPrivacy
                }
            });
            alert('حریم خصوصی با موفقیت تنظیم شد.');
            onUserUpdated();
        } catch (err) {
            alert('تنظیم حریم خصوصی ناموفق بود: ' + err.message);
        } finally {
            setSaving(false);
        }
    }

    async function handleCreateGroup(event) {
        event.preventDefault();
        setCreatingGroup(true);
        try {
            const res = await apiRequest('/groups', {
                method: 'POST',
                body: {
                    title: groupTitle,
                    privacy_type: groupPrivacy,
                    public_handle: groupPrivacy === 'public' ? groupHandle : ''
                }
            });
            setGroupTitle('');
            setGroupHandle('');
            alert('گروه با موفقیت ساخته شد.');
            onClose();
            onUserUpdated(res.data.group_id);
        } catch (err) {
            alert('ساخت گروه ناموفق بود: ' + err.message);
        } finally {
            setCreatingGroup(false);
        }
    }

    async function handleJoinByInvite(event) {
        event.preventDefault();
        const token = inviteToken.trim();
        if (!token) return;
        setJoiningGroup(true);
        try {
            const res = await apiRequest('/groups/join-by-link', {method: 'POST', body: {token}});
            setInviteToken('');
            alert('با موفقیت به گروه پیوستید.');
            onClose();
            onUserUpdated(res.data.group_id);
        } catch (err) {
            alert('پیوستن به گروه ناموفق بود: ' + err.message);
        } finally {
            setJoiningGroup(false);
        }
    }

    async function handleUploadPhoto(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        const formData = new FormData();
        formData.append('photo', file);
        try {
            await apiRequest('/profile/photo', {
                method: 'POST',
                body: formData
            });
            alert('تصویر پروفایل جدید با موفقیت اضافه شد.');
            onUserUpdated();
        } catch (err) {
            alert('آپلود تصویر ناموفق بود: ' + err.message);
        }
    }

    async function handleSetActivePhoto(photoId) {
        try {
            await apiRequest('/profile/photo/active', {
                method: 'POST',
                body: {photo_id: photoId}
            });
            alert('تصویر پروفایل فعال تغییر کرد.');
            onUserUpdated();
        } catch (err) {
            alert('خطا در تغییر تصویر فعال: ' + err.message);
        }
    }

    async function handleDeletePhoto(photoId) {
        if (!confirm('آیا مایل به حذف این عکس پروفایل هستید؟')) return;
        try {
            await apiRequest(`/profile/photo/${photoId}`, {
                method: 'DELETE'
            });
            alert('عکس پروفایل با موفقیت حذف شد.');
            onUserUpdated();
        } catch (err) {
            alert('خطا در حذف عکس: ' + err.message);
        }
    }

    return (
        <div className="dialog-backdrop" role="presentation">
            <section className="dialog dialog-wide" role="dialog" aria-modal="true" aria-label="تنظیمات">
                <header>
                    <h2>تنظیمات سلو</h2>
                    <button className="icon-btn" type="button" onClick={onClose}><Icon name="close"/></button>
                </header>

                <div className="segmented" style={{gridTemplateColumns: 'repeat(4, 1fr)', marginBottom: '12px'}}>
                    <button type="button" className={tab === 'profile' ? 'active' : ''}
                            onClick={() => setTab('profile')}>پروفایل
                    </button>
                    <button type="button" className={tab === 'photos' ? 'active' : ''}
                            onClick={() => setTab('photos')}>عکس‌ها
                    </button>
                    <button type="button" className={tab === 'privacy' ? 'active' : ''}
                            onClick={() => setTab('privacy')}>امنیت
                    </button>
                    <button type="button" className={tab === 'group' ? 'active' : ''}
                            onClick={() => setTab('group')}>گروه‌ها
                    </button>
                </div>

                <div style={{maxHeight: '65vh', overflowY: 'auto', paddingRight: '4px'}}>
                    {tab === 'profile' && (
                        <form onSubmit={handleSaveProfile} className="dialog-form">
                            <label>نام کامل
                                <input value={fullName} onChange={(e) => setFullName(e.target.value)} required/>
                            </label>
                            <label>نام کاربری
                                <input value={username} onChange={(e) => setUsername(e.target.value)} dir="ltr"
                                       required/>
                            </label>
                            <label>ایمیل Gmail
                                <input value={email} type="email" onChange={(e) => setEmail(e.target.value)} dir="ltr"
                                       required/>
                            </label>
                            <label>شماره تلفن
                                <input value={phone} onChange={(e) => setPhone(e.target.value)} dir="ltr"/>
                            </label>
                            <label>بیوگرافی
                                <textarea value={bio} onChange={(e) => setBio(e.target.value)}
                                          placeholder="درباره شما..."/>
                            </label>
                            <button className="primary-btn" type="submit" disabled={saving}>
                                {saving ? 'در حال ذخیره...' : 'ذخیره مشخصات'}
                            </button>
                        </form>
                    )}

                    {tab === 'photos' && (
                        <div style={{display: 'grid', gap: '14px'}}>
                            <PhotoCarousel photos={photos} fallbackName={user.full_name}/>

                            <label className="upload-profile-btn">
                                <Icon name="upload"/> اضافه کردن تصویر جدید
                                <input type="file" onChange={handleUploadPhoto} style={{display: 'none'}}
                                       accept="image/*"/>
                            </label>

                            {photos && photos.length > 0 && (
                                <div>
                                    <h3>مدیریت تمام تصاویر پروفایل</h3>
                                    <div className="photos-grid">
                                        {photos.map((p) => {
                                            const thumbUrl = `${basePath}/photo.php?id=${p.id}&thumb=1`;
                                            return (
                                                <div key={p.id}
                                                     className={`photo-thumb-container ${p.is_active === 1 ? 'active' : ''}`}>
                                                    <img src={thumbUrl} alt="پیکسل پروفایل"/>
                                                    <div className="photo-actions">
                                                        {p.is_active !== 1 && (
                                                            <button type="button" className="photo-action-btn"
                                                                    title="پروفایل اصلی کردن"
                                                                    onClick={() => handleSetActivePhoto(p.id)}>
                                                                <Icon name="check"/>
                                                            </button>
                                                        )}
                                                        <button type="button" className="photo-action-btn delete"
                                                                title="حذف" onClick={() => handleDeletePhoto(p.id)}>
                                                            <Icon name="delete"/>
                                                        </button>
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {tab === 'privacy' && (
                        <div style={{display: 'grid', gap: '16px'}}>
                            <form onSubmit={handleSavePrivacy} className="dialog-form">
                                <label>حریم خصوصی آخرین بازدید
                                    <select value={lastSeenPrivacy} onChange={(e) => setLastSeenPrivacy(e.target.value)}
                                            style={{
                                                width: '100%',
                                                minHeight: '44px',
                                                border: '1px solid var(--line)',
                                                background: 'var(--panel-soft)',
                                                borderRadius: '8px',
                                                padding: '0 10px'
                                            }}>
                                        <option value="everyone">نمایش برای همه (Everyone)</option>
                                        <option value="nobody">هیچ کس (Nobody)</option>
                                    </select>
                                </label>
                                <button className="primary-btn" type="submit" disabled={saving}>
                                    {saving ? 'در حال ذخیره...' : 'ذخیره حریم خصوصی'}
                                </button>
                            </form>

                            <hr style={{border: '0', borderBottom: '1px solid var(--line)', margin: '8px 0'}}/>

                            <form onSubmit={handleSaveProfile} className="dialog-form">
                                <label>تغییر رمز عبور (خالی بگذارید تا بدون تغییر بماند)
                                    <input value={password} type="password" onChange={(e) => {
                                        setPassword(e.target.value);
                                        setPasswordSaved(false);
                                    }} placeholder="رمز عبور جدید..."/>
                                </label>
                                <div className="password-tools">
                                    <button type="button" className="tool-btn subtle" onClick={makeSettingsPassword}>
                                        <Icon name="password"/> تولید رمز قوی
                                    </button>
                                    {generatedPassword && password === generatedPassword && (
                                        <>
                                            <code className="password-preview" dir="ltr">{generatedPassword}</code>
                                            <label className="confirm-check">
                                                <input type="checkbox" checked={passwordSaved}
                                                       onChange={(e) => setPasswordSaved(e.target.checked)}/>
                                                <span>این رمز را در جای امن ذخیره کردم.</span>
                                            </label>
                                        </>
                                    )}
                                </div>
                                <button className="primary-btn" type="submit" disabled={saving}>
                                    {saving ? 'در حال ذخیره...' : 'تغییر رمز عبور'}
                                </button>
                            </form>

                            <hr style={{border: '0', borderBottom: '1px solid var(--line)', margin: '8px 0'}}/>

                            <div style={{
                                display: 'flex',
                                alignItems: 'center',
                                justifySelf: 'stretch',
                                justifyContent: 'space-between',
                                background: 'var(--panel-soft)',
                                padding: '14px',
                                borderRadius: '8px',
                                border: '1px solid var(--line)'
                            }}>
                                <strong style={{fontSize: '14px'}}>تغییر تم رنگی برنامه</strong>
                                <button className="tool-btn" type="button" onClick={onToggleTheme}>
                                    <Icon name={theme === 'dark' ? 'light_mode' : 'dark_mode'}/>
                                    {theme === 'dark' ? 'تم روشن' : 'تم تاریک'}
                                </button>
                            </div>

                            <button className="primary-btn danger" type="button" style={{
                                background: 'var(--danger)',
                                width: '100%',
                                minHeight: '44px',
                                marginTop: '12px'
                            }} onClick={onLogout}>
                                <Icon name="logout" style={{marginLeft: '6px'}}/> خروج از حساب کاربری
                            </button>
                        </div>
                    )}

                    {tab === 'group' && (
                        <>
                            <form onSubmit={handleCreateGroup} className="dialog-form">
                                <h3>ایجاد گروه</h3>
                                <label>نام گروه
                                    <input value={groupTitle} onChange={(e) => setGroupTitle(e.target.value)} required/>
                                </label>
                                <div className="segmented">
                                    <button type="button" className={groupPrivacy === 'private' ? 'active' : ''}
                                            onClick={() => setGroupPrivacy('private')}>خصوصی
                                    </button>
                                    <button type="button" className={groupPrivacy === 'public' ? 'active' : ''}
                                            onClick={() => setGroupPrivacy('public')}>عمومی
                                    </button>
                                </div>
                                {groupPrivacy === 'public' && (
                                    <label>شناسه عمومی گروه (Public Handle)
                                        <input value={groupHandle} onChange={(e) => setGroupHandle(e.target.value)}
                                               dir="ltr" required/>
                                    </label>
                                )}
                                <button className="primary-btn" type="submit" disabled={creatingGroup}>
                                    {creatingGroup ? 'در حال ساخت...' : 'ایجاد گروه جدید'}
                                </button>
                            </form>
                            <form onSubmit={handleJoinByInvite} className="dialog-form" style={{marginTop: '20px'}}>
                                <h3>پیوستن با کد دعوت</h3>
                                <label>کد دعوت گروه خصوصی
                                    <input value={inviteToken} onChange={(e) => setInviteToken(e.target.value)} dir="ltr"
                                           placeholder="کد را اینجا بچسبانید"/>
                                </label>
                                <button className="primary-btn" type="submit" disabled={joiningGroup || !inviteToken.trim()}>
                                    {joiningGroup ? 'در حال پیوستن...' : 'پیوستن به گروه'}
                                </button>
                            </form>
                        </>
                    )}
                </div>
            </section>
        </div>
    );
}
