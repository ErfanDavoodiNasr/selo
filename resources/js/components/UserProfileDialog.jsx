import React, {useEffect, useState} from 'react';
import {apiRequest} from '../lib/api.js';
import Icon from './Icon.jsx';
import PhotoCarousel from './PhotoCarousel.jsx';

export default function UserProfileDialog({userId, onClose, onNotify}) {
    const [profile, setProfile] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        if (!userId) return;
        setLoading(true);
        apiRequest(`/users/${userId}`)
            .then((res) => {
                setProfile(res.data);
            })
            .catch((err) => {
                onNotify?.('خطا در بارگذاری پروفایل کاربر: ' + err.message);
            })
            .finally(() => setLoading(false));
    }, [userId, onNotify]);

    if (!userId) return null;

    return (
        <div className="dialog-backdrop" role="presentation">
            <section className="dialog dialog-wide" role="dialog" aria-modal="true" aria-label="پروفایل کاربر">
                <header>
                    <h2>اطلاعات کاربر</h2>
                    <button className="icon-btn" type="button" onClick={onClose}><Icon name="close"/></button>
                </header>
                {loading ? (
                    <div className="u-text-center">در حال دریافت...</div>
                ) : profile ? (
                    <div className="profile-card">
                        <PhotoCarousel photos={profile.photos} fallbackName={profile.user.full_name}/>
                        <div className="profile-meta-grid">
                            <div className="profile-item">
                                <strong>نام کامل</strong>
                                <span>{profile.user.full_name}</span>
                            </div>
                            <div className="profile-item">
                                <strong>نام کاربری</strong>
                                <span dir="ltr">@{profile.user.username}</span>
                            </div>
                            <div className="profile-item">
                                <strong>آخرین بازدید</strong>
                                <span>{profile.user.status_text}</span>
                            </div>
                            {profile.user.bio && (
                                <div className="profile-item">
                                    <strong>بیوگرافی</strong>
                                    <span>{profile.user.bio}</span>
                                </div>
                            )}
                            {profile.user.phone && (
                                <div className="profile-item">
                                    <strong>شماره تلفن</strong>
                                    <span dir="ltr">{profile.user.phone}</span>
                                </div>
                            )}
                        </div>
                    </div>
                ) : (
                    <div>اطلاعات کاربر یافت نشد.</div>
                )}
            </section>
        </div>
    );
}
