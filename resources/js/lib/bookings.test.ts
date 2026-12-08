import { describe, expect, it } from 'vitest';
import {
    SCHEDULE_PRESETS,
    moneyLines,
    paidPercent,
    splitByPercent,
    unitLabel,
} from './bookings';
import type { BookingDetail } from '@/types/crm';

const booking = (over: Partial<BookingDetail> = {}): BookingDetail =>
    ({
        agreementValue: 10_000_000,
        discount: 0,
        otherCharges: 0,
        netValue: 10_000_000,
        tokenAmount: null,
        unit: null,
        ...over,
    }) as BookingDetail;

describe('moneyLines', () => {
    it('shows only the value and the total when nothing was added or taken off', () => {
        expect(moneyLines(booking()).map((l) => l.label)).toEqual([
            'Agreement value',
            'Net value',
        ]);
    });

    it('lists a discount and other charges, but not money received', () => {
        const lines = moneyLines(
            booking({
                discount: 500_000,
                otherCharges: 200_000,
                netValue: 9_700_000,
                tokenAmount: 1_000_000,
            }),
        );

        expect(lines.map((l) => l.kind)).toEqual([
            'base',
            'less',
            'plus',
            'total',
        ]);
    });
});

describe('unitLabel', () => {
    it('puts the unit number first when the name does not carry it', () => {
        expect(
            unitLabel({
                id: 1,
                reference: 'P-1',
                name: 'Corner villa',
                unitNumber: '3',
                locality: 'Panvel',
            }),
        ).toBe('Unit 3, Corner villa');
    });

    it('does not repeat a number the name already has', () => {
        expect(
            unitLabel({
                id: 1,
                reference: 'P-1',
                name: 'Flat A-1204',
                unitNumber: 'A-1204',
                locality: 'Powai',
            }),
        ).toBe('Flat A-1204');
    });

    it('does not mistake one number for part of another', () => {
        expect(
            unitLabel({
                id: 1,
                reference: 'P-1',
                name: 'House 12',
                unitNumber: '1',
                locality: 'Panvel',
            }),
        ).toBe('Unit 1, House 12');
    });

    it('says so when the unit is gone', () => {
        expect(unitLabel(null)).toBe('Unit removed');
    });
});

describe('splitByPercent', () => {
    it('adds up to the net value exactly, settling rounding on the last step', () => {
        // ₹33,33,333 does not split evenly by 10 / 20 / 70.
        const rows = splitByPercent(33_33_333_00, [
            { label: 'A', percent: 10 },
            { label: 'B', percent: 20 },
            { label: 'C', percent: 70 },
        ]);

        expect(rows.reduce((n, r) => n + r.amount, 0)).toBe(33_33_333_00);
        expect(rows.every((r) => r.amount % 100 === 0)).toBe(true);
    });

    it('splits a round value cleanly', () => {
        expect(
            splitByPercent(1_00_00_000_00, [
                { label: 'A', percent: 10 },
                { label: 'B', percent: 90 },
            ]).map((r) => r.amount),
        ).toEqual([10_00_000_00, 90_00_000_00]);
    });
});

describe('paidPercent', () => {
    it('is the share paid, capped at 100', () => {
        expect(paidPercent(25, 100)).toBe(25);
        expect(paidPercent(120, 100)).toBe(100);
        expect(paidPercent(10, 0)).toBe(0);
    });
});

describe('presets', () => {
    it('each add up to 100 per cent', () => {
        for (const preset of SCHEDULE_PRESETS) {
            expect(preset.steps.reduce((n, s) => n + s.percent, 0)).toBe(100);
        }
    });
});
