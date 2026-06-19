import React from 'react';
import Icon from './Icon.jsx';

const RING_RADIUS = 16;
const RING_CIRCUMFERENCE = 2 * Math.PI * RING_RADIUS;

export function UploadRing({progress}) {
    const clamped = Math.max(0, Math.min(100, Number(progress) || 0));
    const dash = (clamped / 100) * RING_CIRCUMFERENCE;

    return (
        <div className="upload-ring" aria-hidden="true">
            <svg className="upload-ring-svg" viewBox="0 0 36 36">
                <circle className="upload-ring-bg" cx="18" cy="18" r={RING_RADIUS}/>
                <circle
                    className="upload-ring-fg"
                    cx="18"
                    cy="18"
                    r={RING_RADIUS}
                    strokeDasharray={`${dash} ${RING_CIRCUMFERENCE}`}
                />
            </svg>
            <Icon name="cloud_upload"/>
        </div>
    );
}

export function UploadBar({progress}) {
    const clamped = Math.max(0, Math.min(100, Number(progress) || 0));
    return (
        <progress className="upload-progress" value={clamped} max={100} aria-label="پیشرفت آپلود"/>
    );
}
