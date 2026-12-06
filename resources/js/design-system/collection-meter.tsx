import { formatINR, formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';

type Props = {
    /** Amounts in paise. */
    collected: number;
    overdue: number;
    total: number;
    /** "in December", "for Skyline Heights" */
    periodLabel: string;
    className?: string;
};

const pct = (part: number, total: number) =>
    total > 0 ? Math.min(100, Math.max(0, (part / total) * 100)) : 0;

/**
 * Money collected against money due. The collected span is the wing sweep,
 * the one gradient in Irifly; overdue follows in coral; the rest is upcoming.
 */
export function CollectionMeter({
    collected,
    overdue,
    total,
    periodLabel,
    className,
}: Props) {
    const upcoming = Math.max(0, total - collected - overdue);
    const collectedPct = pct(collected, total);
    const overduePct = pct(overdue, total);

    return (
        <div className={cn('flex flex-col gap-2', className)}>
            <div className="flex items-baseline justify-between gap-4">
                <p className="text-sm text-ink-muted">
                    <span
                        className="mr-1.5 text-[28px] leading-8 font-medium tracking-[-0.01em] text-ink tabular-nums"
                        title={formatINR(collected)}
                    >
                        {formatINRShort(collected)}
                    </span>
                    collected of{' '}
                    <span className="tabular-nums">
                        {formatINRShort(total)}
                    </span>{' '}
                    due {periodLabel}
                </p>
                <span className="text-sm text-ink-muted tabular-nums">
                    {Math.round(collectedPct)}%
                </span>
            </div>
            <div
                className="flex h-2.5 overflow-hidden rounded-full bg-surface-sunken"
                role="img"
                aria-label={`Collected ${formatINR(collected)}, overdue ${formatINR(overdue)}, upcoming ${formatINR(upcoming)}`}
            >
                <div
                    className="h-full wing-sweep transition-[width] duration-600 ease-out"
                    style={{ width: `${collectedPct}%` }}
                />
                <div
                    className="h-full bg-coral"
                    style={{ width: `${overduePct}%` }}
                />
            </div>
            <ul className="flex flex-wrap gap-x-4 gap-y-1 text-[13px] leading-[18px] text-ink-muted">
                <li className="inline-flex items-center gap-1.5">
                    <i className="size-2 rounded-full wing-sweep" />
                    Collected
                    <b className="font-medium text-ink tabular-nums">
                        {formatINR(collected)}
                    </b>
                </li>
                <li className="inline-flex items-center gap-1.5">
                    <i className="size-2 rounded-full bg-coral" />
                    Overdue
                    <b className="font-medium text-ink tabular-nums">
                        {formatINR(overdue)}
                    </b>
                </li>
                <li className="inline-flex items-center gap-1.5">
                    <i className="size-2 rounded-full bg-surface-sunken ring-1 ring-line-strong ring-inset" />
                    Upcoming
                    <b className="font-medium text-ink tabular-nums">
                        {formatINR(upcoming)}
                    </b>
                </li>
            </ul>
        </div>
    );
}
