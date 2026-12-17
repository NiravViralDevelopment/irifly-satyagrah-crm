import { TrendingUp } from 'lucide-react';
import { useState } from 'react';
import { DashCard } from '@/components/dashboard/card';
import { cn } from '@/lib/utils';

type Week = { week: string; leads: number; converted: number };

const short = (iso: string) =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('en-IN', {
        day: 'numeric',
        month: 'short',
    });

/** A round top for the axis: 5, 10, 20, 30 ... so gridlines land on easy numbers. */
function niceTop(max: number): number {
    if (max <= 5) {
        return 5;
    }

    const step =
        max <= 20 ? 5 : max <= 100 ? 10 : 10 ** Math.floor(Math.log10(max));

    return Math.ceil(max / step) * step;
}

function Legend() {
    return (
        <ul className="flex gap-4 text-xs text-ink-muted" aria-hidden="true">
            <li className="flex items-center gap-1.5">
                <span className="size-2.5 rounded-[3px] bg-tide" />
                New leads
            </li>
            <li className="flex items-center gap-1.5">
                <span className="size-2.5 rounded-[3px] bg-shoal" />
                Converted
            </li>
        </ul>
    );
}

/**
 * New and converted leads per week for 12 weeks: grouped bars on one axis,
 * a tooltip on hover or keyboard focus, and a table for screen readers.
 */
export function LeadTrend({ weeks }: { weeks: Week[] }) {
    const [active, setActive] = useState<number | null>(null);
    const top = niceTop(
        Math.max(1, ...weeks.flatMap((w) => [w.leads, w.converted])),
    );
    const last = weeks[weeks.length - 1];
    const total = weeks.reduce((n, w) => n + w.leads, 0);
    const won = weeks.reduce((n, w) => n + w.converted, 0);
    const ticks = [top, top / 2, 0];

    return (
        <DashCard
            icon={TrendingUp}
            accent="tide"
            title="Leads by week"
            caption="New leads each week, and how many became buyers."
        >
            <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                <div className="flex gap-6">
                    <p>
                        <span className="block text-[28px] leading-8 font-semibold tracking-[-0.02em] text-ink">
                            {total.toLocaleString('en-IN')}
                        </span>
                        <span className="text-xs text-ink-muted">
                            new in 12 weeks
                        </span>
                    </p>
                    <p>
                        <span className="block text-[28px] leading-8 font-semibold tracking-[-0.02em] text-ink">
                            {won.toLocaleString('en-IN')}
                        </span>
                        <span className="text-xs text-ink-muted">
                            converted
                        </span>
                    </p>
                    <p className="hidden border-l border-line/70 pl-6 sm:block">
                        <span className="block text-[28px] leading-8 font-semibold tracking-[-0.02em] text-ink">
                            {last?.leads ?? 0}
                        </span>
                        <span className="text-xs text-ink-muted">
                            new this week
                        </span>
                    </p>
                </div>
                <Legend />
            </div>

            <div className="mt-5 flex gap-2">
                <div
                    aria-hidden="true"
                    className="flex h-52 w-6 flex-col justify-between text-right text-[11px] leading-none text-ink-muted tabular-nums"
                >
                    {ticks.map((t) => (
                        <span
                            key={t}
                            className="-translate-y-1/2 first:translate-y-0 last:translate-y-0"
                        >
                            {Number.isInteger(t) ? t : ''}
                        </span>
                    ))}
                </div>
                <div className="min-w-0 flex-1">
                    <div className="relative h-52">
                        {ticks.map((t, i) => (
                            <span
                                key={t}
                                className={cn(
                                    'pointer-events-none absolute inset-x-0 h-px',
                                    i === ticks.length - 1
                                        ? 'bg-line'
                                        : 'bg-line/50',
                                )}
                                style={{
                                    top: `${(i / (ticks.length - 1)) * 100}%`,
                                }}
                            />
                        ))}
                        <div className="absolute inset-0 flex items-end gap-1">
                            {weeks.map((w, i) => (
                                <div
                                    key={w.week}
                                    tabIndex={0}
                                    role="img"
                                    aria-label={`Week of ${short(w.week)}: ${w.leads} new, ${w.converted} converted`}
                                    className={cn(
                                        'relative flex h-full flex-1 cursor-default items-end justify-center gap-0.5 rounded-md outline-offset-0 transition-colors',
                                        active === i && 'bg-tide-soft/45',
                                    )}
                                    onPointerEnter={() => setActive(i)}
                                    onPointerLeave={() => setActive(null)}
                                    onFocus={() => setActive(i)}
                                    onBlur={() => setActive(null)}
                                >
                                    <span
                                        className="w-[34%] max-w-3.5 rounded-t-[4px] bg-tide"
                                        style={{
                                            height: `${(w.leads / top) * 100}%`,
                                            minHeight: w.leads ? 3 : 0,
                                        }}
                                    />
                                    <span
                                        className="w-[34%] max-w-3.5 rounded-t-[4px] bg-shoal"
                                        style={{
                                            height: `${(w.converted / top) * 100}%`,
                                            minHeight: w.converted ? 3 : 0,
                                        }}
                                    />
                                    {active === i && (
                                        <span
                                            className={cn(
                                                'absolute bottom-full z-10 mb-2 w-max rounded-lg bg-surface px-3 py-2 text-xs shadow-overlay ring-1 ring-line',
                                                i < 2
                                                    ? 'left-0'
                                                    : i > weeks.length - 3
                                                      ? 'right-0'
                                                      : 'left-1/2 -translate-x-1/2',
                                            )}
                                        >
                                            <span className="block font-medium text-ink">
                                                Week of {short(w.week)}
                                            </span>
                                            <span className="mt-1 flex items-center gap-1.5 text-ink-muted">
                                                <span className="size-2 rounded-[2px] bg-tide" />
                                                <span className="font-semibold text-ink tabular-nums">
                                                    {w.leads}
                                                </span>
                                                new
                                            </span>
                                            <span className="flex items-center gap-1.5 text-ink-muted">
                                                <span className="size-2 rounded-[2px] bg-shoal" />
                                                <span className="font-semibold text-ink tabular-nums">
                                                    {w.converted}
                                                </span>
                                                converted
                                            </span>
                                        </span>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                    <div
                        aria-hidden="true"
                        className="mt-2 flex gap-1 text-[11px] text-ink-muted"
                    >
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
        </DashCard>
    );
}
