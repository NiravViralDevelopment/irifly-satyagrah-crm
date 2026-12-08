import { ArrowDownRight, ArrowUpRight, Minus } from 'lucide-react';
import { cn } from '@/lib/utils';
import { describeChange } from '@/lib/dashboard';
import { formatINRShort } from '@/lib/format';
import type { DashboardKpi } from '@/types/crm';

/** The period's headline numbers, each against the period before. */
export function KpiTiles({
    kpis,
    previousLabel,
}: {
    kpis: DashboardKpi[];
    previousLabel: string;
}) {
    return (
        <dl
            className={cn(
                'grid divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface sm:grid-cols-2 sm:divide-y-0',
                kpis.length >= 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3',
                'lg:divide-x',
            )}
        >
            {kpis.map((k) => {
                const change = describeChange(
                    k.value,
                    k.previous,
                    previousLabel,
                    k.format,
                );
                const good =
                    change.direction === 'same'
                        ? null
                        : (change.direction === 'up') === k.goodWhenUp;
                const Icon =
                    change.direction === 'up'
                        ? ArrowUpRight
                        : change.direction === 'down'
                          ? ArrowDownRight
                          : Minus;

                return (
                    <div
                        key={k.key}
                        className="flex flex-col px-5 py-4 sm:[&:nth-child(2n)]:border-l sm:[&:nth-child(2n)]:border-line lg:[&:nth-child(2n)]:border-l-0 sm:[&:nth-child(n+3)]:border-t sm:[&:nth-child(n+3)]:border-line lg:[&:nth-child(n+3)]:border-t-0"
                    >
                        <dt className="text-xs font-medium text-ink-muted">
                            {k.label}
                        </dt>
                        <dd className="mt-1 text-[28px] leading-8 font-medium tracking-[-0.01em] text-ink tabular-nums">
                            {k.format === 'money'
                                ? formatINRShort(k.value)
                                : k.value.toLocaleString('en-IN')}
                        </dd>
                        <dd
                            className={cn(
                                'mt-1 flex items-center gap-1 text-[13px]',
                                good === null
                                    ? 'text-ink-muted'
                                    : good
                                      ? 'text-shoal-ink'
                                      : 'text-coral-ink',
                            )}
                        >
                            <Icon
                                className="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            {change.text}
                        </dd>
                        <dd className="mt-0.5 text-[13px] text-ink-muted">
                            {k.hint}
                        </dd>
                    </div>
                );
            })}
        </dl>
    );
}
