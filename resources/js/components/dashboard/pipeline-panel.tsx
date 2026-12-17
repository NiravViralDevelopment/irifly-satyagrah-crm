import { Link } from '@inertiajs/react';
import { ChevronRight, Filter } from 'lucide-react';
import { DashCard } from '@/components/dashboard/card';
import { cn } from '@/lib/utils';
import { index as leadsIndex } from '@/routes/leads';
import type { DashboardProps } from '@/types/crm';

/**
 * Open stages move from soft violet to the brand blue as a lead gets closer
 * to buying: one ordered ramp of neighbouring hues, so later reads as
 * stronger. Converted is green and lost is grey.
 */
const openShade = [
    'bg-[color-mix(in_oklab,var(--iris)_40%,var(--surface))]',
    'bg-[color-mix(in_oklab,var(--iris)_70%,var(--surface))]',
    'bg-iris',
    'bg-[color-mix(in_oklab,var(--iris)_45%,var(--tide))]',
    'bg-tide',
];

function fillFor(value: string, openIndex: number): string {
    if (value === 'converted') {
        return 'bg-shoal';
    }

    if (value === 'lost') {
        return 'bg-line-strong/60';
    }

    return openShade[Math.min(openIndex, openShade.length - 1)];
}

/** Every lead by where it stands now; each stage opens its leads. */
export function PipelinePanel({
    pipeline,
}: {
    pipeline: DashboardProps['pipeline'];
}) {
    const max = Math.max(1, ...pipeline.map((s) => s.count));
    const total = pipeline.reduce((n, s) => n + s.count, 0);
    const won = pipeline.find((s) => s.value === 'converted')?.count ?? 0;
    const lost = pipeline.find((s) => s.value === 'lost')?.count ?? 0;
    const open = total - won - lost;
    let openIndex = -1;

    return (
        <DashCard
            icon={Filter}
            accent="iris"
            title="Pipeline"
            caption="Where every lead stands today. Select a stage to see its leads."
        >
            <dl className="grid grid-cols-3 gap-2">
                {[
                    { label: 'Open', value: open, tint: 'bg-iris-soft/70' },
                    {
                        label: 'Converted',
                        value: won,
                        tint: 'bg-shoal-soft/70',
                    },
                    { label: 'Lost', value: lost, tint: 'bg-surface-sunken' },
                ].map((s) => (
                    <div
                        key={s.label}
                        className={cn('rounded-lg px-3 py-2', s.tint)}
                    >
                        <dt className="text-xs font-medium text-ink-muted">
                            {s.label}
                        </dt>
                        <dd className="text-lg leading-6 font-semibold text-ink">
                            {s.value.toLocaleString('en-IN')}
                        </dd>
                    </div>
                ))}
            </dl>

            <ul className="mt-4 flex flex-col">
                {pipeline.map((s) => {
                    if (s.value !== 'converted' && s.value !== 'lost') {
                        openIndex++;
                    }

                    const share =
                        total > 0 ? Math.round((s.count / total) * 100) : 0;

                    return (
                        <li key={s.value}>
                            <Link
                                href={leadsIndex({
                                    query: { status: s.value },
                                })}
                                className="group grid grid-cols-[96px_minmax(0,1fr)_72px] items-center gap-3 rounded-md px-1 py-[7px] text-sm hover:bg-surface-sunken/60 sm:grid-cols-[112px_minmax(0,1fr)_80px]"
                            >
                                <span className="truncate text-ink">
                                    {s.label}
                                </span>
                                <span className="h-2 overflow-hidden rounded-full bg-surface-sunken">
                                    <span
                                        className={cn(
                                            'block h-full rounded-full',
                                            fillFor(s.value, openIndex),
                                        )}
                                        style={{
                                            width: `${(s.count / max) * 100}%`,
                                        }}
                                    />
                                </span>
                                <span className="flex items-center justify-end gap-1.5 tabular-nums">
                                    <span className="font-semibold text-ink">
                                        {s.count}
                                    </span>
                                    <span className="w-8 text-right text-xs text-ink-muted">
                                        {share}%
                                    </span>
                                    <ChevronRight
                                        className="size-3.5 text-ink-disabled opacity-0 transition-opacity group-hover:opacity-100"
                                        aria-hidden="true"
                                    />
                                </span>
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </DashCard>
    );
}
