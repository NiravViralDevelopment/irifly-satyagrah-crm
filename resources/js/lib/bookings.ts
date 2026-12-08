import type { BookingDetail } from '@/types/crm';

/** Where a sale has reached, for the stage path on its page. */
export const BOOKING_STAGES = [
    { value: 'booked', label: 'Booked' },
    { value: 'agreement_signed', label: 'Agreement' },
    { value: 'registered', label: 'Registered' },
] as const;

/**
 * The money breakdown as the page shows it: what was agreed, what came off,
 * what was added, and what is still to come.
 */
export function moneyLines(booking: BookingDetail): {
    label: string;
    amount: number;
    kind: 'base' | 'less' | 'plus' | 'total' | 'paid';
}[] {
    const lines: ReturnType<typeof moneyLines> = [
        {
            label: 'Agreement value',
            amount: booking.agreementValue,
            kind: 'base',
        },
    ];

    if (booking.discount > 0) {
        lines.push({
            label: 'Discount',
            amount: booking.discount,
            kind: 'less',
        });
    }

    if (booking.otherCharges > 0) {
        lines.push({
            label: 'Other charges',
            amount: booking.otherCharges,
            kind: 'plus',
        });
    }

    lines.push({ label: 'Net value', amount: booking.netValue, kind: 'total' });

    if (booking.tokenAmount) {
        lines.push({
            label: 'Token received',
            amount: booking.tokenAmount,
            kind: 'paid',
        });
    }

    return lines;
}

/** What is still owed after the token. */
export function balanceDue(booking: BookingDetail): number {
    return Math.max(0, booking.netValue - (booking.tokenAmount ?? 0));
}

/** A short line naming the unit, for lists and headings. */
export function unitLabel(unit: BookingDetail['unit']): string {
    if (!unit) {
        return 'Unit removed';
    }

    return unit.unitNumber
        ? `Unit ${unit.unitNumber}, ${unit.name}`
        : unit.name;
}
