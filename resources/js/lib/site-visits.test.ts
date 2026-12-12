import { describe, expect, it } from 'vitest';
import { visitsWord, visitWhen } from './site-visits';

describe('visitWhen', () => {
    // 10:00 am on 12 Dec 2026 in India.
    const now = new Date('2026-12-12T04:30:00Z');

    it('names today, tomorrow and yesterday in India', () => {
        expect(visitWhen('2026-12-12T08:30:00Z', now)).toBe('Today, 2:00 pm');
        expect(visitWhen('2026-12-13T05:30:00Z', now)).toBe(
            'Tomorrow, 11:00 am',
        );
        expect(visitWhen('2026-12-11T12:30:00Z', now)).toBe(
            'Yesterday, 6:00 pm',
        );
    });

    it('counts days in India, not in UTC', () => {
        // 11:30 pm UTC on the 12th is already the 13th in India.
        expect(visitWhen('2026-12-12T23:30:00Z', now)).toBe(
            'Tomorrow, 5:00 am',
        );
    });

    it('gives the date further away', () => {
        expect(visitWhen('2026-12-20T05:30:00Z', now)).toBe(
            '20 Dec 2026, 11:00 am',
        );
    });
});

describe('visitsWord', () => {
    it('agrees in number', () => {
        expect(visitsWord(1)).toBe('1 visit');
        expect(visitsWord(0)).toBe('0 visits');
    });
});
