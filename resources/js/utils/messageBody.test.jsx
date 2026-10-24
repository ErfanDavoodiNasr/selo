import React from 'react';
import {describe, expect, it} from 'vitest';
import {render} from '@testing-library/react';
import {parseMessageBody} from './messageBody.jsx';

describe('parseMessageBody', () => {
    it('returns null for empty input', () => {
        expect(parseMessageBody('')).toBeNull();
        expect(parseMessageBody(null)).toBeNull();
        expect(parseMessageBody(undefined)).toBeNull();
    });

    it('keeps plain text as string parts (React-escaped when rendered)', () => {
        const parts = parseMessageBody('<script>alert(1)</script>');
        expect(parts).toHaveLength(1);
        expect(parts[0]).toBe('<script>alert(1)</script>');
        const {container} = render(<div>{parts}</div>);
        expect(container.querySelector('script')).toBeNull();
        expect(container.textContent).toBe('<script>alert(1)</script>');
    });

    it('preserves Persian and ZWNJ text', () => {
        const text = 'می‌خواهم\u200cسلام';
        const parts = parseMessageBody(text);
        expect(parts.join('')).toBe(text);
    });
});
