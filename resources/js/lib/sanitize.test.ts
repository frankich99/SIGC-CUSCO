import { describe, expect, it } from 'vitest';
import { escapeHtml, safeHttpUrl } from './sanitize';

describe('sanitize helpers', () => {
    it('escapes HTML special characters against XSS interpolation', () => {
        expect(escapeHtml('<script>alert("xss")</script> & \'quote\'')).toBe(
            '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt; &amp; &#039;quote&#039;',
        );
        expect(escapeHtml(null)).toBe('');
        expect(escapeHtml(20)).toBe('20');
    });

    it('accepts only http/https schemes and rejects javascript/data URLs', () => {
        expect(safeHttpUrl('https://meet.google.com/abc-defg-hij')).toBe(
            'https://meet.google.com/abc-defg-hij',
        );
        expect(safeHttpUrl('http://localhost:8000/material.pdf')).toBe(
            'http://localhost:8000/material.pdf',
        );
        expect(safeHttpUrl('javascript:alert(1)')).toBeNull();
        expect(
            safeHttpUrl('data:text/html,<script>alert(1)</script>'),
        ).toBeNull();
        expect(safeHttpUrl('   ')).toBeNull();
        expect(safeHttpUrl(null)).toBeNull();
    });
});
