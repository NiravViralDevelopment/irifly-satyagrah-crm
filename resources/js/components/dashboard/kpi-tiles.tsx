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
                'grid grid-cols-2 overflow-hidden rounded-lg border border-line bg-surface',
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
                        className="flex min-w-0 flex-col px-4 py-3 sm:px-5 sm:py-4 [&:nth-child(2n)]:border-l [&:nth-child(2n)]:border-line lg:[&:nth-child(2n)]:border-l-0 [&:nth-child(n+3)]:border-t [&:nth-child(n+3)]:border-line lg:[&:nth-child(n+3)]:border-t-0"
                    >
                        <dt className="text-xs font-medium text-ink-muted">
                            {k.label}
                        </dt>
                        <dd className="mt-1 text-2xl leading-8 font-medium tracking-[-0.01em] text-ink tabular-nums sm:text-[28px]">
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
