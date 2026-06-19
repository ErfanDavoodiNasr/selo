import React, {useState} from 'react';
import {apiRequest} from '../lib/api.js';
import {generateStrongPassword} from '../utils/password.js';
import Icon from './Icon.jsx';

export default function AuthScreen({onAuthenticated}) {
    const [mode, setMode] = useState('login');
    const [form, setForm] = useState({});
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);
    const [generatedPassword, setGeneratedPassword] = useState('');
    const [passwordSaved, setPasswordSaved] = useState(false);

    const update = (event) => {
        if (event.target.name === 'password') {
            setPasswordSaved(false);
        }
        setForm((current) => ({...current, [event.target.name]: event.target.value}));
    };

    async function submit(event) {
        event.preventDefault();
        setError('');
        if (mode === 'register' && generatedPassword && form.password === generatedPassword && !passwordSaved) {
            setError('قبل از ثبت‌نام تایید کنید که رمز عبور تولید شده را ذخیره کرده‌اید.');
            return;
        }
        setLoading(true);
        try {
            const path = mode === 'login' ? '/login' : '/register';
            const body = mode === 'login'
                ? {identifier: form.identifier, password: form.password}
                : {
                    full_name: form.full_name,
                    username: form.username,
                    email: form.email,
                    password: form.password,
                };
            await apiRequest(path, {method: 'POST', body});
            await onAuthenticated();
        } catch (err) {
            setError(err.message);
        } finally {
            setLoading(false);
        }
    }

    function makePassword() {
        const password = generateStrongPassword();
        setGeneratedPassword(password);
        setPasswordSaved(false);
        setForm((current) => ({...current, password}));
    }

    return (
        <main className="auth-view">
            <section className="auth-card" aria-label="ورود به سلو">
                <div className="auth-brand">
                    <div className="brand-mark">S</div>
                    <div>
                        <h1>SELO</h1>
                    </div>
                </div>

                <div className="segmented" role="tablist" aria-label="نوع ورود">
                    <button type="button" className={mode === 'login' ? 'active' : ''}
                            onClick={() => setMode('login')}>ورود
                    </button>
                    <button type="button" className={mode === 'register' ? 'active' : ''}
                            onClick={() => setMode('register')}>ثبت‌نام
                    </button>
                </div>

                <form className="auth-form" onSubmit={submit}>
                    {mode === 'register' && (
                        <>
                            <label>نام کامل<input name="full_name" autoComplete="name" required
                                                  onChange={update}/></label>
                            <label>نام کاربری<input name="username" autoComplete="username" dir="ltr" required
                                                    onChange={update}/></label>
                            <label>ایمیل Gmail<input name="email" type="email" autoComplete="email" dir="ltr" required
                                                     onChange={update}/></label>
                        </>
                    )}
                    {mode === 'login' && (
                        <label>نام کاربری یا ایمیل<input name="identifier" autoComplete="username" dir="ltr" required
                                                         onChange={update}/></label>
                    )}
                    <label>رمز عبور<input name="password" type="password"
                                          value={form.password || ''}
                                          autoComplete={mode === 'login' ? 'current-password' : 'new-password'} required
                                          onChange={update}/></label>
                    {mode === 'register' && (
                        <div className="password-tools">
                            <button type="button" className="tool-btn subtle" onClick={makePassword}>
                                <Icon name="password"/> تولید رمز قوی
                            </button>
                            {generatedPassword && form.password === generatedPassword && (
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
                    )}
                    {error && <div className="form-error" role="alert">{error}</div>}
                    <button className="primary-btn" type="submit"
                            disabled={loading}>{loading ? 'در حال پردازش...' : mode === 'login' ? 'ورود' : 'ساخت حساب'}</button>
                </form>
            </section>
        </main>
    );
}
