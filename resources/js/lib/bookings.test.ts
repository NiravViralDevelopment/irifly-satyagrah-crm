import { describe, expect, it } from 'vitest';
import { balanceDue, moneyLines, unitLabel } from './bookings';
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

    it('lists a discount, other charges and the token when they are set', () => {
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
            'paid',
        ]);
    });
});

describe('balanceDue', () => {
    it('takes the token off the net value', () => {
        expect(
            balanceDue(
                booking({ netValue: 10_000_000, tokenAmount: 1_000_000 }),
            ),
        ).toBe(9_000_000);
    });

    it('never goes below zero', () => {
        expect(
            balanceDue(booking({ netValue: 1_000, tokenAmount: 5_000 })),
        ).toBe(0);
    });
});

describe('unitLabel', () => {
    it('puts the unit number first when there is one', () => {
        expect(
            unitLabel({
                id: 1,
                reference: 'P-1',
                name: 'House 3',
                unitNumber: '3',
                locality: 'Panvel',
            }),
        ).toBe('Unit 3, House 3');
    });

    it('says so when the unit is gone', () => {
        expect(unitLabel(null)).toBe('Unit removed');
    });
});
