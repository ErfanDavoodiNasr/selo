import React, {useState} from 'react';
import {initials} from '../utils/chat.js';
import {apiUrl} from '../lib/api.js';

export default function PhotoCarousel({photos, fallbackName}) {
    const [index, setIndex] = useState(0);

    if (!photos || photos.length === 0) {
        return (
            <div className="avatar-carousel">
                <div className="brand-mark large"
                     style={{width: '100%', height: '100%', borderRadius: '0', fontSize: '5rem'}}>
                    {initials(fallbackName)}
                </div>
            </div>
        );
    }

    const current = photos[index];
    const photoUrl = `${basePath}/photo.php?id=${current.id}`;

    return (
        <div className="avatar-carousel">
            <img src={photoUrl} alt="پروفایل" className="carousel-img"/>
            {photos.length > 1 && (
                <>
                    <button type="button" className="carousel-ctrl prev"
                            onClick={() => setIndex((index + 1) % photos.length)}>
                        <Icon name="chevron_right"/>
                    </button>
                    <button type="button" className="carousel-ctrl next"
                            onClick={() => setIndex((index - 1 + photos.length) % photos.length)}>
                        <Icon name="chevron_left"/>
                    </button>
                    <div className="carousel-dots">
                        {photos.map((_, i) => (
                            <button
                                key={i}
                                type="button"
                                className={`carousel-dot ${i === index ? 'active' : ''}`}
                                onClick={() => setIndex(i)}
                            />
                        ))}
                    </div>
                </>
            )}
        </div>
    );
}
