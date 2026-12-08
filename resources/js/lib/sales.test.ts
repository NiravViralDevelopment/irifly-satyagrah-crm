import { describe, expect, it } from 'vitest';
import { achievement, monthLong, monthShort, standing } from './sales';

describe('achievement', () => {
    it('is the share of the target reached', () => {
        expect(achievement(75, 100)).toBe(75);
        expect(achievement(150, 100)).toBe(150);
    });

    it('is null when there is no target', () => {
        expect(achievement(500, 0)).toBeNull();
    });
});

describe('standing', () => {
    it('reads the share as behind, close or met', () => {
        expect(standing(null)).toBe('none');
        expect(standing(40)).toBe('behind');
        expect(standing(80)).toBe('close');
        expect(standing(100)).toBe('met');
        expect(standing(130)).toBe('met');
    });
});

describe('month names', () => {
    it('reads a year-month key', () => {
        expect(monthShort('2026-01')).toBe('Jan');
        expect(monthLong('2026-12')).toBe('December 2026');
    });
});
