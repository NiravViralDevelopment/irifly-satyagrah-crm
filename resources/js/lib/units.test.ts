import { describe, expect, it } from 'vitest';
import { previewUnits, unitAt, unitCount } from '@/lib/units';

describe('unit numbers', () => {
    it('numbers a sequence with a prefix and padding', () => {
        const spec = {
            scheme: 'sequence',
            prefix: 'B',
            start: 1,
            count: 12,
            digits: 3,
        } as const;

        expect(unitCount(spec)).toBe(12);
        expect(unitAt(spec, 0)).toBe('B001');
        expect(previewUnits(spec)).toBe('B001, B002, B003 … B012');
        expect(previewUnits({ ...spec, count: 2 })).toBe('B001, B002');
        expect(
            unitAt(
                {
                    scheme: 'sequence',
                    prefix: 'P',
                    start: 3101,
                    count: 1,
                    digits: 4,
                },
                0,
            ),
        ).toBe('P3101');
    });

    it('numbers by floor like the server does', () => {
        const spec = {
            scheme: 'floor',
            prefix: 'P',
            floorFrom: 1,
            floorTo: 31,
            perFloor: 4,
        } as const;

        expect(unitCount(spec)).toBe(124);
        expect(unitAt(spec, 4)).toBe('P201');
        expect(unitAt(spec, 122)).toBe('P3103');
        expect(previewUnits(spec)).toBe('P101, P102, P103 … P3104');
        expect(unitCount({ ...spec, floorTo: 0 })).toBe(0);
    });

    it('leaves the floor out on the ground floor', () => {
        const ground = {
            scheme: 'floor',
            prefix: 'G',
            floorFrom: 0,
            floorTo: 1,
            perFloor: 2,
        } as const;

        expect(previewUnits(ground, 4)).toBe('G01, G02, G101, G102');
    });
});
