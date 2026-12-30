import React from 'react';
import {fireEvent, render, screen, waitFor} from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import {describe, expect, it, vi} from 'vitest';
import MessageEditDialog from './MessageEditDialog.jsx';

describe('MessageEditDialog', () => {
    it('saves trimmed text and closes after success', async () => {
        const user = userEvent.setup();
        const onSave = vi.fn().mockResolvedValue(undefined);
        const onClose = vi.fn();
        render(<MessageEditDialog message={{id: 5, body: 'متن قبلی'}} onSave={onSave} onClose={onClose}/>);

        const textarea = screen.getByRole('textbox', {name: 'متن پیام'});
        expect(textarea).toHaveFocus();
        await user.clear(textarea);
        await user.type(textarea, '  متن تازه  ');
        await user.click(screen.getByRole('button', {name: 'ذخیره تغییرات'}));

        await waitFor(() => expect(onSave).toHaveBeenCalledWith('متن تازه'));
        expect(onClose).toHaveBeenCalledOnce();
    });

    it('keeps the editor open and shows a save error', async () => {
        const user = userEvent.setup();
        const onSave = vi.fn().mockRejectedValue(new Error('ارتباط قطع شد'));
        const onClose = vi.fn();
        render(<MessageEditDialog message={{id: 6, body: 'متن'}} onSave={onSave} onClose={onClose}/>);

        await user.click(screen.getByRole('button', {name: 'ذخیره تغییرات'}));

        expect(await screen.findByRole('alert')).toHaveTextContent('ارتباط قطع شد');
        expect(onClose).not.toHaveBeenCalled();
        expect(screen.getByRole('dialog', {name: 'ویرایش پیام'})).toBeInTheDocument();
    });

    it('closes on Escape and blocks empty messages', async () => {
        const user = userEvent.setup();
        const onSave = vi.fn();
        const onClose = vi.fn();
        render(<MessageEditDialog message={{id: 7, body: 'متن'}} onSave={onSave} onClose={onClose}/>);

        await user.clear(screen.getByRole('textbox', {name: 'متن پیام'}));
        expect(screen.getByRole('button', {name: 'ذخیره تغییرات'})).toBeDisabled();
        expect(onSave).not.toHaveBeenCalled();

        fireEvent.keyDown(document, {key: 'Escape'});
        expect(onClose).toHaveBeenCalledOnce();
    });
});
