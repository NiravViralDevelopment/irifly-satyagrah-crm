import { useState } from 'react';
import { Panel } from '@/design-system';
import { cn } from '@/lib/utils';

type Week = { week: string; leads: number; converted: number };

const short = (iso: string) =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('en-IN', {
        day: 'numeric',
        month: 'short',
    });

/**
 * New and converted leads per week for 12 weeks: grouped bars on one axis,
 * a tooltip on hover or focus, and a table for screen readers.
 */
export function LeadTrend({ weeks }: { weeks: Week[] }) {
    const [active, setActive] = useState<number | null>(null);
    const max = Math.max(1, ...weeks.flatMap((w) => [w.leads, w.converted]));
    const last = weeks[weeks.length - 1];
    const total = weeks.reduce((n, w) => n + w.leads, 0);

    return (
        <Panel title="Leads by week" bodyClassName="px-5 pt-3 pb-4">
            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-[13px]">
                <p className="text-ink-muted">
                    {total.toLocaleString('en-IN')} new in 12 weeks. This week:{' '}
                    <span className="font-medium text-ink tabular-nums">
                        {last?.leads ?? 0}
                    </span>{' '}
                    new,{' '}
                    <span className="font-medium text-ink tabular-nums">
                        {last?.converted ?? 0}
                    </span>{' '}
                    converted.
                </p>
                <ul className="flex gap-4 text-ink-muted" aria-hidden="true">
                    <li className="flex items-center gap-1.5">
                        <span className="size-2.5 rounded-sm bg-tide" />
                        New
                    </li>
                    <li className="flex items-center gap-1.5">
                        <span className="size-2.5 rounded-sm bg-shoal" />
                        Converted
                    </li>
                </ul>
            </div>

            <div className="relative mt-4" aria-hidden="true">
                <div className="pointer-events-none absolute inset-x-0 top-0 flex items-center gap-2">
                    <span className="h-px flex-1 border-t border-dashed border-line" />
                    <span className="text-[11px] text-ink-muted tabular-nums">
                        {max}
                    </span>
                </div>
                <div className="pointer-events-none absolute inset-x-0 bottom-0 h-px bg-line-strong/50" />
                <div className="flex h-40 items-end gap-1 pr-6">
                    {weeks.map((w, i) => (
                        <div
                            key={w.week}
                            className={cn(
                                'relative flex h-full flex-1 cursor-default items-end justify-center gap-0.5 rounded-sm',
                                active === i && 'bg-surface-sunken',
                            )}
                            onPointerEnter={() => setActive(i)}
                            onPointerLeave={() => setActive(null)}
                        >
                            <span
                                className="w-[38%] max-w-3 rounded-t bg-tide"
                                style={{
                                    height: `${(w.leads / max) * 100}%`,
                                    minHeight: w.leads ? 2 : 0,
                                }}
                            />
                            <span
                                className="w-[38%] max-w-3 rounded-t bg-shoal"
                                style={{
                                    height: `${(w.converted / max) * 100}%`,
                                    minHeight: w.converted ? 2 : 0,
                                }}
                            />
                            {active === i && (
                                <span className="absolute bottom-full left-1/2 z-10 mb-1 w-max -translate-x-1/2 rounded-md bg-surface px-2.5 py-1.5 text-xs shadow-overlay ring-1 ring-line">
                                    <span className="block text-ink-muted">
                                        Week of {short(w.week)}
                                    </span>
                                    <span className="flex items-center gap-1.5">
                                        <span className="h-0.5 w-3 bg-tide" />
                                        <span className="font-semibold text-ink tabular-nums">
                                            {w.leads}
                                        </span>
                                        <span className="text-ink-muted">
                                            new
                                        </span>
                                    </span>
                                    <span className="flex items-center gap-1.5">
                                        <span className="h-0.5 w-3 bg-shoal" />
                                        <span className="font-semibold text-ink tabular-nums">
                                            {w.converted}
                                        </span>
                                        <span className="text-ink-muted">
                                            converted
                                        </span>
                                    </span>
                                </span>
                            )}
                        </div>
                    ))}
                </div>
                <div className="mt-1.5 flex gap-1 pr-6 text-[11px] text-ink-muted">
                    {weeks.map((w, i) => (
                        <span
                            key={w.week}
                            className="flex-1 text-center whitespace-nowrap"
                        >
                            {i % 3 === 0 || i === weeks.length - 1
                                ? short(w.week)
                                : ''}
                        </span>
                    ))}
                </div>
            </div>

            <table className="sr-only">
                <caption>New and converted leads by week</caption>
                <thead>
                    <tr>
                        <th scope="col">Week of</th>
                        <th scope="col">New leads</th>
                        <th scope="col">Converted</th>
                    </tr>
                </thead>
                <tbody>
                    {weeks.map((w) => (
                        <tr key={w.week}>
                            <th scope="row">{short(w.week)}</th>
                            <td>{w.leads}</td>
                            <td>{w.converted}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Panel>
    );
}
