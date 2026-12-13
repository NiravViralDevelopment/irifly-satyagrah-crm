import { Head, Link, router } from '@inertiajs/react';
import { ActivityFeed } from '@/components/dashboard/activity-feed';
import { InventoryPanel } from '@/components/dashboard/inventory-panel';
import { KpiTiles } from '@/components/dashboard/kpi-tiles';
import { LeadTrend } from '@/components/dashboard/lead-trend';
import { PrioritiesPanel } from '@/components/dashboard/priorities-panel';
import { TeamTable } from '@/components/dashboard/team-table';
import { TodayPanel } from '@/components/dashboard/today-panel';
import { PageHeader, Panel, SelectInput } from '@/design-system';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as leadsIndex } from '@/routes/leads';
import type { DashboardProps } from '@/types/crm';

/**
 * Module 1: the business at a glance for the chosen period and project.
 * Figures follow what the person may see: agents see their own work.
 */
export default function Dashboard({
    greeting,
    period,
    periods,
    scope,
    kpis,
    today,
    priorities,
    inventory,
    trend,
    pipeline,
    sources,
    team,
    activity,
}: DashboardProps) {
    const maxStage = Math.max(1, ...pipeline.map((s) => s.count));
    const maxSource = Math.max(1, ...sources.map((s) => s.leads));
    const hasToday = Boolean(today.followUps || today.tasks);
    const hasMine = hasToday || priorities !== null;

    return (
        <>
            <Head title="Dashboard" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title={greeting}
                    description={`${scope ?? 'All projects'}, ${period.description}`}
                    actions={
                        <SelectInput
                            aria-label="Period"
                            value={period.value}
                            onChange={(e) =>
                                router.get(
                                    dashboard().url,
                                    e.target.value === 'month'
                                        ? {}
                                        : { range: e.target.value },
                                    { preserveScroll: true, replace: true },
                                )
                            }
                            options={periods}
                            wrapperClassName="w-48"
                        />
                    }
                />

                <KpiTiles kpis={kpis} previousLabel={period.previousLabel} />

                {(hasMine || inventory) && (
                    <div
                        className={cn(
                            'grid grid-cols-1 items-start gap-6 [&>*]:min-w-0',
                            hasMine &&
                                inventory &&
                                'lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]',
                        )}
                    >
                        {hasMine && (
                            <div className="flex flex-col gap-6 [&>*]:min-w-0">
                                {hasToday && <TodayPanel today={today} />}
                                {priorities && (
                                    <PrioritiesPanel items={priorities} />
                                )}
                            </div>
                        )}
                        {inventory && (
                            <InventoryPanel
                                inventory={inventory}
                                scope={scope}
                            />
                        )}
                    </div>
                )}

                <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-2 [&>*]:min-w-0">
                    <LeadTrend weeks={trend} />
                    <Panel title="Pipeline" bodyClassName="px-5 py-4">
                        <ul className="flex flex-col gap-2.5">
                            {pipeline.map((s) => (
                                <li key={s.value}>
                                    <Link
                                        href={leadsIndex({
                                            query: { status: s.value },
                                        })}
                                        className="grid grid-cols-[104px_1fr_40px] items-center gap-3 rounded-sm text-sm hover:text-ink"
                                    >
                                        <span className="text-ink-muted">
                                            {s.label}
                                        </span>
                                        <span className="h-2 overflow-hidden rounded-full bg-surface-sunken">
                                            <span
                                                className={cn(
                                                    'block h-full rounded-full',
                                                    s.value === 'converted'
                                                        ? 'bg-shoal'
                                                        : s.value === 'lost'
                                                          ? 'bg-line-strong'
                                                          : 'bg-tide',
                                                )}
                                                style={{
                                                    width: `${(s.count / maxStage) * 100}%`,
                                                }}
                                            />
                                        </span>
                                        <span className="text-right font-medium text-ink tabular-nums">
                                            {s.count}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                        <p className="mt-3 text-xs text-ink-muted">
                            Every lead by where it stands now. Select a stage to
                            see its leads.
                        </p>
                    </Panel>
                </div>

                <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-2 [&>*]:min-w-0">
                    <Panel title="Lead sources" bodyClassName="px-5 py-4">
                        {sources.length === 0 ? (
                            <p className="text-sm text-ink-muted">
                                No new leads {period.label.toLowerCase()}.
                                Sources appear here as leads come in.
                            </p>
                        ) : (
                            <>
                                <ul className="flex flex-col gap-3">
                                    {sources.map((s) => (
                                        <li key={s.value} className="text-sm">
                                            <div className="flex items-baseline justify-between gap-3">
                                                <span className="text-ink">
                                                    {s.label}
                                                </span>
                                                <span className="text-xs text-ink-muted tabular-nums">
                                                    <span className="font-medium text-ink">
                                                        {s.leads}
                                                    </span>{' '}
                                                    {s.leads === 1
                                                        ? 'lead'
                                                        : 'leads'}
                                                    , {s.converted} converted
                                                </span>
                                            </div>
                                            <span className="mt-1.5 flex h-2 overflow-hidden rounded-full bg-surface-sunken">
                                                <span
                                                    className="h-full rounded-full bg-lagoon"
                                                    style={{
                                                        width: `${(s.leads / maxSource) * 100}%`,
                                                    }}
                                                />
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                                <p className="mt-3 text-xs text-ink-muted">
                                    New leads {period.label.toLowerCase()}, and
                                    how many of them have converted.
                                </p>
                            </>
                        )}
                    </Panel>
                    <ActivityFeed items={activity} />
                </div>

                {team && team.length > 1 && (
                    <TeamTable
                        team={team}
                        periodLabel={period.label}
                        showFollowUps={today.followUps !== null}
                    />
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
