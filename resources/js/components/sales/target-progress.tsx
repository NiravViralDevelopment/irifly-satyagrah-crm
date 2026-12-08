import { Panel } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { achievement, standing } from '@/lib/sales';
import { cn } from '@/lib/utils';

type Target = {
    value: number;
    units: number;
    achievedValue: number;
    achievedUnits: number;
};

const fill = {
    none: 'bg-line-strong',
    behind: 'bg-amber',
    close: 'bg-tide',
    met: 'bg-shoal',
} as const;

/** One bar per measure: how much of the period's target has been sold. */
export function TargetProgress({
    target,
    periodLabel,
}: {
    target: Target;
    periodLabel: string;
}) {
    const rows = [
        {
            label: 'Value',
            achieved: target.achievedValue,
            target: target.value,
            show: (n: number) => formatINRShort(n),
        },
        {
            label: 'Units',
            achieved: target.achievedUnits,
            target: target.units,
            show: (n: number) => n.toLocaleString('en-IN'),
        },
    ].filter((r) => r.target > 0);

    return (
        <Panel title={`Against target, ${periodLabel.toLowerCase()}`}>
            <ul className="flex flex-col gap-4 px-5 py-4">
                {rows.map((r) => {
                    const pct = achievement(r.achieved, r.target);
                    const tone = standing(pct);

                    return (
                        <li key={r.label}>
                            <div className="flex items-baseline justify-between gap-3 text-sm">
                                <span className="text-ink-muted">
                                    {r.label}
                                </span>
                                <span className="text-ink tabular-nums">
                                    <span className="font-semibold">
                                        {r.show(r.achieved)}
                                    </span>{' '}
                                    of {r.show(r.target)}
                                    <span className="ml-2 text-ink-muted">
                                        {pct}%
                                    </span>
                                </span>
                            </div>
                            <div
                                className="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-sunken"
                                role="progressbar"
                                aria-label={`${r.label} against target`}
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={Math.min(100, pct ?? 0)}
                            >
                                <div
                                    className={cn(
                                        'h-full rounded-full',
                                        fill[tone],
                                    )}
                                    style={{
                                        width: `${Math.min(100, pct ?? 0)}%`,
                                    }}
                                />
                            </div>
                        </li>
                    );
                })}
            </ul>
        </Panel>
    );
}
