import {
    ArrowDownRight,
    ArrowUpRight,
    CalendarCheck2,
    Handshake,
    KeyRound,
    UserPlus,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { glow, IconChip } from '@/components/dashboard/card';
import type { Accent } from '@/components/dashboard/card';
import { formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DashboardKpi } from '@/types/crm';

const look: Record<string, { icon: LucideIcon; accent: Accent }> = {
    leads: { icon: UserPlus, accent: 'tide' },
    converted: { icon: Handshake, accent: 'shoal' },
    units: { icon: KeyRound, accent: 'amber' },
    followUps: { icon: CalendarCheck2, accent: 'iris' },
};

function amount(k: DashboardKpi, n: number): string {
    return k.format === 'money' ? formatINRShort(n) : n.toLocaleString('en-IN');
}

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
                'grid grid-cols-2 gap-3 sm:gap-4',
                kpis.length >= 4 ? 'xl:grid-cols-4' : 'xl:grid-cols-3',
            )}
        >
            {kpis.map((k) => {
                const { icon, accent } = look[k.key] ?? {
                    icon: UserPlus,
                    accent: 'tide' as const,
                };
                const diff = k.value - k.previous;
                const good = diff === 0 ? null : diff > 0 === k.goodWhenUp;
                const Arrow = diff > 0 ? ArrowUpRight : ArrowDownRight;

                return (
                    <div
                        key={k.key}
                        className="relative isolate flex min-w-0 flex-col overflow-hidden rounded-xl border border-line/80 bg-surface p-4 shadow-raise sm:p-5"
                    >
                        <span
                            className={cn(
                                'pointer-events-none absolute -top-16 -right-16 -z-10 size-44 rounded-full opacity-80 blur-2xl',
                                glow[accent],
                            )}
                            aria-hidden="true"
                        />
                        <div className="flex items-start justify-between gap-3">
                            <dt className="pt-1 text-sm font-medium text-ink-muted">
                                {k.label}
                            </dt>
                            <IconChip
                                icon={icon}
                                accent={accent}
                                className="hidden sm:flex"
                            />
                        </div>
                        <dd className="mt-1 text-[28px] leading-9 font-semibold tracking-[-0.02em] text-ink sm:text-[34px] sm:leading-10">
                            {amount(k, k.value)}
                        </dd>
                        <dd className="mt-2 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[13px] text-ink-muted">
                            <span
                                className={cn(
                                    'inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-xs font-semibold',
                                    good === null &&
                                        'bg-surface-sunken text-ink-muted',
                                    good === true &&
                                        'bg-shoal-soft text-shoal-ink',
                                    good === false &&
                                        'bg-coral-soft text-coral-ink',
                                )}
                            >
                                {diff !== 0 && (
                                    <Arrow
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                )}
                                {diff === 0
                                    ? 'No change'
                                    : `${diff > 0 ? '+' : '−'}${amount(k, Math.abs(diff))}`}
                            </span>
                            <span>vs {previousLabel}</span>
                        </dd>
                        <dd className="mt-3 border-t border-line/70 pt-3 text-[13px] text-ink-muted">
                            {k.hint}
                        </dd>
                    </div>
                );
            })}
        </dl>
    );
}
