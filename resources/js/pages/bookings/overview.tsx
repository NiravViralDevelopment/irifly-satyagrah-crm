import { Head, Link, router } from '@inertiajs/react';
import { Target } from 'lucide-react';
import { useState } from 'react';
import { KpiTiles } from '@/components/dashboard/kpi-tiles';
import { SalesTrend } from '@/components/sales/sales-trend';
import { TargetProgress } from '@/components/sales/target-progress';
import {
    type SalesTeamRow,
    TeamPerformance,
} from '@/components/sales/team-performance';
import { type TargetRow, TargetsSheet } from '@/components/sales/targets-sheet';
import { Button } from '@/components/ui/button';
import { PageHeader, Panel, SelectInput } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { index as bookingsIndex } from '@/routes/bookings';
import { index as salesIndex } from '@/routes/sales';
import type { DashboardKpi, Option } from '@/types/crm';

type Props = {
    period: {
        value: string;
        label: string;
        description: string;
        previousLabel: string;
    };
    periods: Option[];
    scope: string | null;
    kpis: DashboardKpi[];
    target: {
        value: number;
        units: number;
        achievedValue: number;
        achievedUnits: number;
    } | null;
    trend: { month: string; sales: number; value: number }[];
    projects: {
        id: number | null;
        name: string;
        sales: number;
        value: number;
    }[];
    team: SalesTeamRow[];
    targets: { month: string; rows: TargetRow[] };
    can: { setTargets: boolean };
};

/** Sales at a glance: the period's figures, against target, by month and by person. */
export default function SalesOverview({
    period,
    periods,
    scope,
    kpis,
    target,
    trend,
    projects,
    team,
    targets,
    can,
}: Props) {
    const [settingTargets, setSettingTargets] = useState(false);

    return (
        <>
            <Head title="Sales overview" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Sales overview"
                    description={`${scope ?? 'All projects'}, ${period.description}`}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <SelectInput
                                aria-label="Period"
                                value={period.value}
                                onChange={(e) =>
                                    router.get(
                                        salesIndex().url,
                                        e.target.value === 'month'
                                            ? {}
                                            : { range: e.target.value },
                                        { preserveScroll: true, replace: true },
                                    )
                                }
                                options={periods}
                                wrapperClassName="w-48"
                            />
                            {can.setTargets && (
                                <Button
                                    variant="outline"
                                    onClick={() => setSettingTargets(true)}
                                >
                                    <Target />
                                    Set targets
                                </Button>
                            )}
                        </div>
                    }
                />

                <KpiTiles kpis={kpis} previousLabel={period.previousLabel} />

                <div className="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
                    <div className="min-w-0">
                        <SalesTrend months={trend} />
                    </div>
                    <div className="flex min-w-0 flex-col gap-6">
                        {target ? (
                            <TargetProgress
                                target={target}
                                periodLabel={period.label}
                            />
                        ) : (
                            <Panel title="Targets">
                                <p className="px-5 py-4 text-sm text-ink-muted">
                                    {can.setTargets
                                        ? 'No targets set for this period. Set them to see progress here and against each person.'
                                        : 'No target has been set for you in this period.'}
                                </p>
                            </Panel>
                        )}

                        {projects.length > 0 && (
                            <Panel title="By project">
                                <ul className="divide-y divide-line">
                                    {projects.map((p) => (
                                        <li
                                            key={p.id ?? 'none'}
                                            className="flex items-baseline justify-between gap-3 px-5 py-2.5 text-sm"
                                        >
                                            <span className="truncate text-ink">
                                                {p.name}
                                            </span>
                                            <span className="shrink-0 text-ink tabular-nums">
                                                {formatINRShort(p.value)}
                                                <span className="ml-2 text-ink-muted">
                                                    {p.sales}{' '}
                                                    {p.sales === 1
                                                        ? 'sale'
                                                        : 'sales'}
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </Panel>
                        )}
                    </div>
                </div>

                <TeamPerformance team={team} periodLabel={period.label} />

                <p className="text-[13px] text-ink-muted">
                    Sales count from the booking date and go to the sales person
                    on the sale. Targets cover every project.{' '}
                    <Link
                        href={bookingsIndex().url}
                        className="text-tide-ink hover:underline"
                    >
                        See every booking
                    </Link>
                </p>
            </div>

            {can.setTargets && (
                <TargetsSheet
                    open={settingTargets}
                    onClose={() => setSettingTargets(false)}
                    month={targets.month}
                    rows={targets.rows}
                />
            )}
        </>
    );
}
