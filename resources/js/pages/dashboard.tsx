import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { ActivityFeed } from '@/components/dashboard/activity-feed';
import { InventoryPanel } from '@/components/dashboard/inventory-panel';
import { KpiTiles } from '@/components/dashboard/kpi-tiles';
import { LeadTrend } from '@/components/dashboard/lead-trend';
import { PipelinePanel } from '@/components/dashboard/pipeline-panel';
import { PrioritiesPanel } from '@/components/dashboard/priorities-panel';
import { SourcesPanel } from '@/components/dashboard/sources-panel';
import { TeamTable } from '@/components/dashboard/team-table';
import { TodayPanel } from '@/components/dashboard/today-panel';
import { SelectInput } from '@/design-system';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type { DashboardProps } from '@/types/crm';

/** A quiet label over a group of cards, so the page reads in parts. */
function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="flex flex-col gap-3">
            <h2 className="flex items-center gap-3 text-xs font-semibold tracking-[0.08em] text-ink-muted uppercase">
                {title}
                <span className="h-px flex-1 bg-line/70" aria-hidden="true" />
            </h2>
            {children}
        </section>
    );
}

const todayLine = () =>
    new Date().toLocaleDateString('en-IN', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        timeZone: 'Asia/Kolkata',
    });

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
    const hasToday = Boolean(today.followUps || today.tasks);
    const hasMine = hasToday || priorities !== null;

    return (
        <>
            <Head title="Dashboard" />
            <div className="relative isolate">
                {/* A soft wash of the brand blue behind the greeting; fades out before the cards. */}
                <div
                    className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-72 bg-gradient-to-b from-tide-soft/70 via-tide-soft/25 to-transparent"
                    aria-hidden="true"
                />
                <div className="mx-auto flex w-full max-w-content flex-col gap-8 px-4 py-6 sm:px-6 lg:py-8">
                    <header className="flex flex-wrap items-end justify-between gap-4">
                        <div className="min-w-0">
                            <p className="text-[13px] font-medium text-tide-ink">
                                {todayLine()}
                            </p>
                            <h1 className="mt-1 text-[26px] leading-8 font-semibold tracking-[-0.015em] text-ink sm:text-[30px] sm:leading-9">
                                {greeting}
                            </h1>
                            <p className="mt-1 text-sm text-ink-muted">
                                {scope ?? 'All projects'} · {period.description}
                            </p>
                        </div>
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
                            wrapperClassName="w-48 [&_select]:bg-surface"
                        />
                    </header>

                    <KpiTiles
                        kpis={kpis}
                        previousLabel={period.previousLabel}
                    />

                    {hasMine && (
                        <Section title="Today">
                            <div
                                className={cn(
                                    'grid grid-cols-1 gap-5 [&>*]:min-w-0',
                                    hasToday &&
                                        priorities &&
                                        'xl:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]',
                                )}
                            >
                                {hasToday && <TodayPanel today={today} />}
                                {priorities && (
                                    <PrioritiesPanel items={priorities} />
                                )}
                            </div>
                        </Section>
                    )}

                    {inventory && (
                        <Section title="Projects">
                            <InventoryPanel
                                inventory={inventory}
                                scope={scope}
                            />
                        </Section>
                    )}

                    <Section title="Leads">
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] [&>*]:min-w-0">
                            <LeadTrend weeks={trend} />
                            <PipelinePanel pipeline={pipeline} />
                        </div>
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] [&>*]:min-w-0">
                            <SourcesPanel
                                sources={sources}
                                periodLabel={period.label}
                            />
                            <ActivityFeed items={activity} />
                        </div>
                    </Section>

                    {team && team.length > 1 && (
                        <Section title="Team">
                            <TeamTable
                                team={team}
                                periodLabel={period.label}
                                showFollowUps={today.followUps !== null}
                            />
                        </Section>
                    )}
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
