import React from 'react';
import {render, screen} from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import {describe, expect, it, vi} from 'vitest';
import MessageBubble from './MessageBubble.jsx';

describe('MessageBubble', () => {
    it('exposes and closes the message menu with Escape', async () => {
        const user = userEvent.setup();
        render(
            <MessageBubble
                message={{id: 12, sender_id: 1, body: 'سلام', created_at: '2026-12-30 10:00:00'}}
                currentUserId={1}
                chatType="direct"
                onReply={vi.fn()}
                onForward={vi.fn()}
                onPin={vi.fn()}
                onReact={vi.fn()}
                onEdit={vi.fn()}
                onDeleteMe={vi.fn()}
                onDeleteAll={vi.fn()}
            />
        );

        const trigger = screen.getByRole('button', {name: 'گزینه‌های پیام'});
        expect(trigger).toHaveAttribute('aria-haspopup', 'menu');
        expect(trigger).toHaveAttribute('aria-expanded', 'false');

        await user.click(trigger);
        expect(screen.getByRole('menu', {name: 'گزینه‌های پیام'})).toBeInTheDocument();
        expect(trigger).toHaveAttribute('aria-expanded', 'true');

        await user.keyboard('{Escape}');
        expect(screen.queryByRole('menu', {name: 'گزینه‌های پیام'})).not.toBeInTheDocument();
    });
});
