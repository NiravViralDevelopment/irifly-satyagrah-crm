import { cn } from '@/lib/utils';

export type Bar = {
    key: string;
    label: string;
    value: number;
    /** What is printed: "₹4.2 L", "38 leads". */
    display: string;
    /** A second line under the label. */
    detail?: string;
};

/**
 * One measure across a handful of items: a labelled bar per item, longest
 * first as given, with the value printed so no one has to read the bar. The
 * bars are drawn for the eye only; the text carries the numbers.
 */
export function BarList({
    bars,
    tone = 'tide',
    empty,
}: {
    bars: Bar[];
    tone?: 'tide' | 'shoal' | 'amber' | 'coral';
    empty: string;
}) {
    const max = Math.max(1, ...bars.map((b) => Math.abs(b.value)));

    if (bars.every((b) => b.value === 0)) {
        return <p className="px-5 py-6 text-sm text-ink-muted">{empty}</p>;
    }

    return (
        <ul className="flex flex-col gap-3 px-5 py-4">
            {bars.map((b) => (
                <li key={b.key}>
                    <div className="flex items-baseline justify-between gap-3 text-sm">
                        <span className="min-w-0 truncate text-ink">
                            {b.label}
                        </span>
                        <span className="shrink-0 font-medium text-ink tabular-nums">
                            {b.display}
                        </span>
                    </div>
                    <div
                        className="mt-1 h-2 overflow-hidden rounded-full bg-surface-sunken"
                        aria-hidden="true"
                    >
                        <div
                            className={cn(
                                'h-full rounded-full',
                                tone === 'tide' && 'bg-tide',
                                tone === 'shoal' && 'bg-shoal',
                                tone === 'amber' && 'bg-amber',
                                tone === 'coral' && 'bg-coral',
                            )}
                            style={{
                                width: `${(Math.abs(b.value) / max) * 100}%`,
                                minWidth: b.value ? 4 : 0,
                            }}
                        />
                    </div>
                    {b.detail && (
                        <p className="mt-1 text-[13px] text-ink-muted">
                            {b.detail}
                        </p>
                    )}
                </li>
            ))}
        </ul>
    );
}
