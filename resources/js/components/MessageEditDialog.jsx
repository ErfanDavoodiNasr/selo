import React, {useEffect, useRef, useState} from 'react';

export default function MessageEditDialog({message, onClose, onSave}) {
    const [body, setBody] = useState('');
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');
    const textareaRef = useRef(null);
    const characterCount = [...body].length;

    useEffect(() => {
        if (!message) return;
        setBody(message.body || '');
        setError('');
        setSaving(false);
        textareaRef.current?.focus();
    }, [message]);

    useEffect(() => {
        if (!message) return undefined;

        function handleKeyDown(event) {
            if (event.key === 'Escape' && !saving) onClose();
        }

        document.addEventListener('keydown', handleKeyDown);
        return () => document.removeEventListener('keydown', handleKeyDown);
    }, [message, onClose, saving]);

    if (!message) return null;

    async function submit(event) {
        event.preventDefault();
        const nextBody = body.trim();
        if (!nextBody) {
            setError('متن پیام نمی‌تواند خالی باشد.');
            return;
        }
        if ([...nextBody].length > 4000) {
            setError('متن پیام نباید بیشتر از ۴۰۰۰ نویسه باشد.');
            return;
        }

        setSaving(true);
        setError('');
        try {
            await onSave(nextBody);
            onClose();
        } catch (saveError) {
            setError(saveError?.message || 'ویرایش پیام ناموفق بود.');
        } finally {
            setSaving(false);
        }
    }

    return (
        <div
            className="dialog-backdrop"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget && !saving) onClose();
            }}
        >
            <section className="dialog message-edit-dialog" role="dialog" aria-modal="true" aria-labelledby="edit-message-title">
                <header>
                    <h2 id="edit-message-title">ویرایش پیام</h2>
                    <button className="icon-btn" type="button" aria-label="بستن ویرایش پیام" disabled={saving} onClick={onClose}>
                        ×
                    </button>
                </header>
                <form className="dialog-form" onSubmit={submit}>
                    <label htmlFor="edit-message-body">متن پیام</label>
                    <textarea
                        ref={textareaRef}
                        id="edit-message-body"
                        value={body}
                        onChange={(event) => setBody(event.target.value)}
                        aria-describedby="edit-message-count"
                        disabled={saving}
                        rows={5}
                    />
                    <div className="edit-message-meta">
                        <span id="edit-message-count" aria-live="polite">{characterCount} / ۴۰۰۰</span>
                        {error && <p className="edit-error" role="alert">{error}</p>}
                    </div>
                    <footer>
                        <button type="button" disabled={saving} onClick={onClose}>انصراف</button>
                        <button type="submit" className="primary-btn" disabled={saving || !body.trim()}>
                            {saving ? 'در حال ذخیره…' : 'ذخیره تغییرات'}
                        </button>
                    </footer>
                </form>
            </section>
        </div>
    );
}
