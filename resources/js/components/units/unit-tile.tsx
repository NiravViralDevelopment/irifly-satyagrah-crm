import { formatINRShort } from '@/lib/format';
import type { GridUnit } from '@/lib/unit-grid';
import { cn } from '@/lib/utils';

/** Colours by status. Sold and rented are realised value, so they use shoal. */
export const STATUS_STYLES: Record<string, { tile: string; dot: string }> = {
    available: {
        tile: 'border-tide/35 bg-tide-soft text-tide-ink hover:border-tide',
        dot: 'bg-tide',
    },
    booked: {
        tile: 'border-amber/50 bg-amber-soft text-amber-ink hover:border-amber',
        dot: 'bg-amber',
    },
    sold: {
        tile: 'border-shoal/50 bg-shoal-soft text-shoal-ink hover:border-shoal',
        dot: 'bg-shoal',
    },
    rented: {
        tile: 'border-lagoon/40 bg-surface text-ink hover:border-lagoon',
        dot: 'bg-lagoon',
    },
    withdrawn: {
        tile: 'border-line bg-surface-sunken text-ink-muted hover:border-line-strong',
        dot: 'bg-ink-muted',
    },
};

/** One unit: its number, what it is, and the price or who took it. */
export function UnitTile({
    unit,
    statusLabel,
    dimmed,
    onOpen,
}: {
    unit: GridUnit;
    statusLabel: string;
    dimmed: boolean;
    onOpen: () => void;
}) {
    const style = STATUS_STYLES[unit.status] ?? STATUS_STYLES.withdrawn;
    const kind = unit.bedrooms ? `${unit.bedrooms} BHK` : unit.type;
    const detail =
        unit.customer && unit.status !== 'available'
            ? unit.customer
            : unit.price > 0
              ? formatINRShort(unit.price)
              : null;

    return (
        <button
            type="button"
            onClick={onOpen}
            aria-label={`${unit.number}, ${kind}, ${statusLabel}${detail ? `, ${detail}` : ''}`}
            className={cn(
                'flex min-h-[4.25rem] flex-col items-center justify-center rounded-md border px-2 py-2 text-center transition-opacity focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus',
                style.tile,
                dimmed && 'opacity-25',
            )}
        >
            <span className="text-sm leading-tight font-semibold tabular-nums">
                {unit.number}
            </span>
            <span className="mt-0.5 text-[11px] leading-tight opacity-80">
                {kind}
            </span>
            {detail && (
                <span className="mt-0.5 max-w-full truncate text-[11px] leading-tight font-medium">
                    {detail}
                </span>
            )}
        </button>
    );
}
