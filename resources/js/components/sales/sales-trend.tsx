import { useState } from 'react';
import { Panel } from '@/design-system';
import { formatINR, formatINRShort } from '@/lib/format';
import { monthLong, monthShort } from '@/lib/sales';
import { cn } from '@/lib/utils';

type Month = { month: string; sales: number; value: number };

/**
 * Sales value by month for twelve months: one bar a month, the count and value
 * in a tooltip on hover or focus, and a table for screen readers.
 */
export function SalesTrend({ months }: { months: Month[] }) {
    const [active, setActive] = useState<number | null>(null);
    const max = Math.max(1, ...months.map((m) => m.value));
    const total = months.reduce((n, m) => n + m.value, 0);
    const units = months.reduce((n, m) => n + m.sales, 0);

    return (
        <Panel title="Sales value by month" bodyClassName="px-5 pt-3 pb-4">
            <p className="text-[13px] text-ink-muted">
                {units === 0 ? (
                    'No sales in the last 12 months.'
                ) : (
                    <>
                        <span className="font-medium text-ink tabular-nums">
                            {formatINRShort(total)}
                        </span>{' '}
                        across {units.toLocaleString('en-IN')}{' '}
                        {units === 1 ? 'sale' : 'sales'} in 12 months.
                    </>
                )}
            </p>

            <div className="relative mt-4" aria-hidden="true">
                <div className="pointer-events-none absolute inset-x-0 top-0 flex items-center gap-2">
                    <span className="h-px flex-1 border-t border-dashed border-line" />
                    <span className="text-[11px] text-ink-muted tabular-nums">
                        {formatINRShort(max)}
                    </span>
                </div>
                <div className="pointer-events-none absolute inset-x-0 bottom-0 h-px bg-line-strong/50" />
                <div className="flex h-40 items-end gap-1 pr-12">
                    {months.map((m, i) => (
                        <div
                            key={m.month}
                            className={cn(
                                'relative flex h-full flex-1 cursor-default items-end justify-center rounded-sm',
                                active === i && 'bg-surface-sunken',
                            )}
                            onPointerEnter={() => setActive(i)}
                            onPointerLeave={() => setActive(null)}
                        >
                            <span
                                className="w-[55%] max-w-6 rounded-t bg-tide"
                                style={{
                                    height: `${(m.value / max) * 100}%`,
                                    minHeight: m.value ? 2 : 0,
                                }}
                            />
                            {active === i && (
                                <span className="absolute bottom-full left-1/2 z-10 mb-1 w-max -translate-x-1/2 rounded-md bg-surface px-2.5 py-1.5 text-xs shadow-overlay ring-1 ring-line">
                                    <span className="block text-ink-muted">
                                        {monthLong(m.month)}
                                    </span>
                                    <span className="block font-semibold text-ink tabular-nums">
                                        {formatINR(m.value)}
                                    </span>
                                    <span className="block text-ink-muted tabular-nums">
                                        {m.sales}{' '}
                                        {m.sales === 1 ? 'sale' : 'sales'}
                                    </span>
                                </span>
                            )}
                        </div>
                    ))}
                </div>
                <div className="mt-1.5 flex gap-1 pr-12 text-[11px] text-ink-muted">
                    {months.map((m, i) => (
                        <span key={m.month} className="flex-1 text-center">
                            {i % 2 === 0 || i === months.length - 1
                                ? monthShort(m.month)
                                : ''}
                        </span>
                    ))}
                </div>
            </div>

            <table className="sr-only">
                <caption>Sales by month</caption>
                <thead>
                    <tr>
                        <th scope="col">Month</th>
                        <th scope="col">Sales</th>
                        <th scope="col">Value</th>
                    </tr>
                </thead>
                <tbody>
                    {months.map((m) => (
                        <tr key={m.month}>
                            <th scope="row">{monthLong(m.month)}</th>
                            <td>{m.sales}</td>
                            <td>{formatINR(m.value)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Panel>
    );
}
