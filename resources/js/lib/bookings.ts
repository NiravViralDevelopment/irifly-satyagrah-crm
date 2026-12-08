import type { BookingDetail } from '@/types/crm';

/** Where a sale has reached, for the stage path on its page. */
export const BOOKING_STAGES = [
    { value: 'booked', label: 'Booked' },
    { value: 'agreement_signed', label: 'Agreement' },
    { value: 'registered', label: 'Registered' },
] as const;

/**
 * The price breakdown as the page shows it: what was agreed, what came off,
 * what was added. Money received is shown separately, from the receipts.
 */
export function moneyLines(booking: BookingDetail): {
    label: string;
    amount: number;
    kind: 'base' | 'less' | 'plus' | 'total';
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

    return lines;
}

/** Whether a name already carries the unit number as a word of its own. */
function namesNumber(name: string, number: string): boolean {
    const escaped = number.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    return new RegExp(`(^|[\\s,/])${escaped}($|[\\s,])`, 'i').test(name);
}

/** A short line naming the unit, for lists and headings. */
export function unitLabel(unit: BookingDetail['unit']): string {
    if (!unit) {
        return 'Unit removed';
    }

    if (!unit.unitNumber || namesNumber(unit.name, unit.unitNumber)) {
        return unit.name;
    }

    return `Unit ${unit.unitNumber}, ${unit.name}`;
}

/** A ready-made split of the net value, as builders usually stage it. */
export const SCHEDULE_PRESETS: {
    name: string;
    steps: { label: string; percent: number }[];
}[] = [
    {
        name: 'Booking, agreement, possession (10 / 20 / 70)',
        steps: [
            { label: 'On booking', percent: 10 },
            { label: 'On agreement', percent: 20 },
            { label: 'On possession', percent: 70 },
        ],
    },
    {
        name: 'Construction linked (10 / 15 / 15 / 15 / 15 / 15 / 15)',
        steps: [
            { label: 'On booking', percent: 10 },
            { label: 'On agreement', percent: 15 },
            { label: 'On plinth', percent: 15 },
            { label: 'On first slab', percent: 15 },
            { label: 'On last slab', percent: 15 },
            { label: 'On finishing', percent: 15 },
            { label: 'On possession', percent: 15 },
        ],
    },
    {
        name: 'Down payment (30 / 70)',
        steps: [
            { label: 'Down payment', percent: 30 },
            { label: 'On possession', percent: 70 },
        ],
    },
];

/**
 * Split a net value by percentages in whole rupees. Rounding is settled on
 * the last step, so the steps always add up to the net value exactly.
 */
export function splitByPercent(
    netPaise: number,
    steps: { label: string; percent: number }[],
): { label: string; amount: number }[] {
    const rupees = Math.floor(netPaise / 100);
    let allotted = 0;

    return steps.map((step, i) => {
        const amount =
            i === steps.length - 1
                ? rupees - allotted
                : Math.round((rupees * step.percent) / 100);
        allotted += amount;

        return { label: step.label, amount: amount * 100 };
    });
}

/** How much of the sale has been paid, as a whole percentage. */
export function paidPercent(paid: number, net: number): number {
    if (net <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((paid / net) * 100));
}

/** Words and tone for an instalment's state. */
export const INSTALLMENT_STATES = {
    paid: { label: 'Paid', tone: 'shoal' },
    part: { label: 'Part-paid', tone: 'tide' },
    overdue: { label: 'Overdue', tone: 'coral' },
    upcoming: { label: 'Upcoming', tone: 'neutral' },
} as const;
