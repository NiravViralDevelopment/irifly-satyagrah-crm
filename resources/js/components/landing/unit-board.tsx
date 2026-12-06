import { PencilLine } from 'lucide-react';
import { StatusBadge } from '@/design-system';
import { statusWash } from '@/lib/property';
import { cn } from '@/lib/utils';
import type { Tone } from '@/types/crm';

/** A small, static copy of the Properties page for one project, for the landing page. */
const units: {
    name: string;
    was?: string;
    status: 'sold' | 'booked' | 'available';
    price: string;
    facts: string;
}[] = [
    {
        name: 'P1201',
        status: 'sold',
        price: '₹1.18 Cr',
        facts: '3 BHK, 1,640 sq ft',
    },
    {
        name: 'P1202',
        status: 'available',
        price: '₹96 L',
        facts: '2 BHK, 1,180 sq ft',
    },
    {
        name: 'P1203',
        was: '47',
        status: 'booked',
        price: '₹1.24 Cr',
        facts: '3 BHK, 1,640 sq ft',
    },
    {
        name: 'P1204',
        status: 'available',
        price: '₹98 L',
        facts: '2 BHK, 1,180 sq ft',
    },
    {
        name: 'P1101',
        status: 'sold',
        price: '₹1.16 Cr',
        facts: '3 BHK, 1,640 sq ft',
    },
    {
        name: 'P1102',
        status: 'sold',
        price: '₹94 L',
        facts: '2 BHK, 1,180 sq ft',
    },
];

const tone: Record<string, Tone> = {
    sold: 'shoal',
    booked: 'amber',
    available: 'tide',
};

const label: Record<string, string> = {
    sold: 'Sold',
    booked: 'Booked',
    available: 'Available',
};

export function UnitBoard() {
    return (
        <div
            aria-hidden="true"
            className="rounded-xl border border-line bg-canvas p-4 shadow-overlay sm:p-5"
        >
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <p className="text-sm font-semibold text-ink">
                    Bhavya Heights, 56 units
                </p>
                <p className="text-xs text-ink-muted">Sorted by unit number</p>
            </div>
            <ul className="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-3">
                {units.map((u) => (
                    <li
                        key={u.name}
                        className={cn(
                            'relative rounded-lg border border-line bg-surface p-3',
                            statusWash(u.status),
                        )}
                    >
                        <div className="flex items-start justify-between gap-2">
                            <span className="text-sm font-semibold text-ink tabular-nums">
                                {u.price}
                            </span>
                            <StatusBadge tone={tone[u.status]}>
                                {label[u.status]}
                            </StatusBadge>
                        </div>
                        <p className="mt-1 flex items-center gap-1 text-sm font-medium text-ink tabular-nums">
                            {u.name}
                            {u.was && (
                                <PencilLine
                                    className="size-3.5 text-ink-muted"
                                    aria-hidden="true"
                                />
                            )}
                        </p>
                        <p className="text-xs text-ink-muted">{u.facts}</p>
                        {u.was && (
                            <p className="absolute -top-3 right-3 rounded-full bg-ink px-2 py-0.5 text-[11px] font-medium text-white tabular-nums">
                                Was {u.was}, renamed
                            </p>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}
