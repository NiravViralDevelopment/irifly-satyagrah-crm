import { describe, expect, it } from 'vitest';
import { describeChange, whenText } from '@/lib/dashboard';

describe('describeChange', () => {
    it('says how the period compares with the one before', () => {
        expect(describeChange(12, 4, 'last month')).toEqual({
            text: '8 more than last month',
            direction: 'up',
        });
        expect(describeChange(3, 5, 'last month').text).toBe(
            '2 fewer than last month',
        );
        expect(describeChange(0, 0, 'last quarter').text).toBe(
            'Same as last quarter',
        );
    });
});

describe('whenText', () => {
    const now = new Date('2026-12-15T10:00:00Z'); // 3:30 pm in India

    it('shows the time today, yesterday, or the date', () => {
        expect(whenText('2026-12-15T04:00:00Z', now)).toMatch(/9:30/);
        expect(whenText('2026-12-14T09:00:00Z', now)).toBe('Yesterday');
        expect(whenText('2026-12-10T09:00:00Z', now)).toBe('10 Dec');
    });
});
