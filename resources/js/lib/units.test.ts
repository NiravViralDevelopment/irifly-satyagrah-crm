import { describe, expect, it } from 'vitest';
import { previewNumbers } from '@/lib/units';

describe('previewNumbers', () => {
    it('shows the numbers new cards will get', () => {
        expect(previewNumbers(1, 50)).toBe('1, 2, 3 … 50');
        expect(previewNumbers(13, 4)).toBe('13, 14, 15, 16');
        expect(previewNumbers(1, 1)).toBe('1');
        expect(previewNumbers(1, 0)).toBe('');
    });
});
