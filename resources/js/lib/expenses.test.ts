import { describe, expect, it } from 'vitest';
import { compareMonths, monthLabel, shiftMonth } from './expenses';

describe('months', () => {
    it('labels a month and all time', () => {
        expect(monthLabel('2026-12')).toBe('December 2026');
        expect(monthLabel('all')).toBe('All time');
    });

    it('moves across a year end', () => {
        expect(shiftMonth('2026-01', -1)).toBe('2025-12');
        expect(shiftMonth('2026-12', 1)).toBe('2027-01');
        expect(shiftMonth('2026-06', 0)).toBe('2026-06');
    });
});

describe('compareMonths', () => {
    it('says up, down or same', () => {
        expect(compareMonths(112, 100, 'November')).toBe('Up 12% on November');
        expect(compareMonths(70, 100, 'November')).toBe('Down 30% on November');
        expect(compareMonths(100, 100, 'November')).toBe('Same as November');
    });

    it('stays quiet with nothing to compare', () => {
        expect(compareMonths(500, 0, 'November')).toBeNull();
    });
});
