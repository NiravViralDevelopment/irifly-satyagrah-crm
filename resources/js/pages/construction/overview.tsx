import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, CalendarClock, HardHat } from 'lucide-react';
import { EmptyState, PageHeader, Panel, StatusBadge } from '@/design-system';
import { dueText, progressTone } from '@/lib/construction';
import { formatDate, formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as milestonesIndex } from '@/routes/construction/milestones';
import { index as partiesIndex } from '@/routes/construction/parties';
import { index as logIndex } from '@/routes/construction/log';
import type {
    Milestone,
    ProjectProgress,
    QualityInspection,
} from '@/types/crm';

type Props = {
    scope: string | null;
    projects: ProjectProgress[];
    summary: {
        stages: number;
        inProgress: number;
        done: number;
        late: number;
        labourCostThisMonth: number;
        spendThisMonth: number;
        labourCostAll: number;
        spendAll: number;
        contractors: number;
        vendors: number;
    };
    late: Milestone[];
    dueSoon: Milestone[];
    checks: QualityInspection[];
    spendByCategory: { value: string; label: string; amount: number }[];
    can: { manage: boolean };
};

/** How the building work is going (module 88). */
export default function ConstructionOverview({
    scope,
    projects,
    summary,
    late,
    dueSoon,
    checks,
    spendByCategory,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);
    const spentAll = summary.spendAll + summary.labourCostAll;
    const spentMonth = summary.spendThisMonth + summary.labourCostThisMonth;
    const topSpend = Math.max(1, ...spendByCategory.map((c) => c.amount));

    return (
        <>
            <Head title="Site overview" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Site overview"
                    description={
                        summary.stages === 0
                            ? 'No stages of work yet. Add them on Site progress to see where each project stands.'
                            : `${scope ?? 'All projects'}: ${summary.stages} ${summary.stages === 1 ? 'stage' : 'stages'}, ${summary.done} done, ${summary.inProgress} under way.`
                    }
                />

                {summary.stages === 0 ? (
                    <Panel>
                        <EmptyState
                            icon={HardHat}
                            title="Nothing on site yet"
                            description="Start by listing the stages each project is built in, then report progress against them as work goes on."
                            action={
                                <Link
                                    href={milestonesIndex().url}
                                    className="text-tide-ink hover:underline"
                                >
                                    Go to Site progress
                                </Link>
                            }
                        />
                    </Panel>
                ) : (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <Tile
                                label="Work done"
                                value={`${projects.length > 0 ? Math.round(projects.reduce((n, p) => n + p.progress, 0) / projects.length) : 0}%`}
                                hint={`Across ${projects.length} ${projects.length === 1 ? 'project' : 'projects'}`}
                            />
                            <Tile
                                label="Running late"
                                value={String(summary.late)}
                                hint="Stages past their planned end"
                                tone={summary.late > 0 ? 'coral' : undefined}
                            />
                            <Tile
                                label="Spent this month"
                                value={formatINRShort(spentMonth)}
                                hint="Labour and site expenses"
                            />
                            <Tile
                                label="Spent in all"
                                value={formatINRShort(spentAll)}
                                hint={`${formatINRShort(summary.labourCostAll)} labour, ${formatINRShort(summary.spendAll)} other`}
                            />
                        </div>

                        <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                            <Panel title="Progress by project">
                                <ul className="divide-y divide-line">
                                    {projects.map((p) => (
                                        <li key={p.id} className="px-5 py-3">
                                            <div className="flex items-baseline justify-between gap-3">
                                                <span className="truncate text-sm font-medium text-ink">
                                                    {p.name}
                                                </span>
                                                <span className="shrink-0 text-sm text-ink tabular-nums">
                                                    {p.progress}%
                                                </span>
                                            </div>
                                            <div
                                                className="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-sunken"
                                                role="progressbar"
                                                aria-label={`${p.name} work done`}
                                                aria-valuemin={0}
                                                aria-valuemax={100}
                                                aria-valuenow={p.progress}
                                            >
                                                <div
                                                    className={cn(
                                                        'h-full rounded-full',
                                                        p.late > 0
                                                            ? 'bg-amber'
                                                            : 'bg-tide',
                                                    )}
                                                    style={{
                                                        width: `${p.progress}%`,
                                                    }}
                                                />
                                            </div>
                                            <p className="mt-1 text-[13px] text-ink-muted">
                                                {p.done ?? 0} of {p.stages}{' '}
                                                {p.stages === 1
                                                    ? 'stage'
                                                    : 'stages'}{' '}
                                                done
                                                {p.late > 0 && (
                                                    <span className="text-coral-ink">
                                                        , {p.late} late
                                                    </span>
                                                )}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            </Panel>

                            <div className="flex min-w-0 flex-col gap-6">
                                <Panel title="Where the money went">
                                    {spendByCategory.length === 0 ? (
                                        <p className="px-5 py-4 text-sm text-ink-muted">
                                            No site expenses recorded yet.{' '}
                                            <Link
                                                href={logIndex().url}
                                                className="text-tide-ink hover:underline"
                                            >
                                                Site log
                                            </Link>
                                        </p>
                                    ) : (
                                        <ul className="flex flex-col gap-2.5 px-5 py-4">
                                            {spendByCategory.map((c) => (
                                                <li key={c.value}>
                                                    <div className="flex items-baseline justify-between gap-3 text-sm">
                                                        <span className="truncate text-ink">
                                                            {c.label}
                                                        </span>
                                                        <span className="shrink-0 text-ink tabular-nums">
                                                            {formatINRShort(
                                                                c.amount,
                                                            )}
                                                        </span>
                                                    </div>
                                                    <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-surface-sunken">
                                                        <div
                                                            className="h-full rounded-full bg-tide"
                                                            style={{
                                                                width: `${(c.amount / topSpend) * 100}%`,
                                                            }}
                                                        />
                                                    </div>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </Panel>

                                <Panel title="On the books">
                                    <dl className="grid grid-cols-2 gap-4 px-5 py-4">
                                        <div>
                                            <dt className="text-xs text-ink-muted">
                                                Contractors
                                            </dt>
                                            <dd className="text-lg font-semibold text-ink tabular-nums">
                                                {summary.contractors}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-ink-muted">
                                                Vendors
                                            </dt>
                                            <dd className="text-lg font-semibold text-ink tabular-nums">
                                                {summary.vendors}
                                            </dd>
                                        </div>
                                    </dl>
                                    <p className="border-t border-line px-5 py-2.5 text-[13px]">
                                        <Link
                                            href={partiesIndex().url}
                                            className="text-tide-ink hover:underline"
                                        >
                                            Contractors and vendors
                                        </Link>
                                    </p>
                                </Panel>
                            </div>
                        </div>

                        <div className="grid gap-6 lg:grid-cols-2">
                            <StageList
                                title="Running late"
                                icon={AlertTriangle}
                                stages={late}
                                today={today}
                                empty="Nothing is past its planned end."
                            />
                            <StageList
                                title="Due in the next month"
                                icon={CalendarClock}
                                stages={dueSoon}
                                today={today}
                                empty="Nothing falls due in the next 30 days."
                            />
                        </div>

                        {checks.length > 0 && (
                            <Panel title="Checks that need attention">
                                <ul className="divide-y divide-line">
                                    {checks.map((c) => (
                                        <li
                                            key={c.id}
                                            className="flex items-start justify-between gap-3 px-5 py-2.5"
                                        >
                                            <span className="min-w-0">
                                                <span className="block truncate text-sm text-ink">
                                                    {c.title}
                                                </span>
                                                <span className="block truncate text-[13px] text-ink-muted">
                                                    {formatDate(c.inspectedOn)}
                                                    {c.milestone
                                                        ? `, ${c.milestone.name}`
                                                        : ''}
                                                    {c.recheckOn
                                                        ? `, recheck ${formatDate(c.recheckOn)}`
                                                        : ''}
                                                </span>
                                            </span>
                                            <StatusBadge tone={c.result.tone}>
                                                {c.result.label}
                                            </StatusBadge>
                                        </li>
                                    ))}
                                </ul>
                            </Panel>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

function Tile({
    label,
    value,
    hint,
    tone,
}: {
    label: string;
    value: string;
    hint: string;
    tone?: 'coral';
}) {
    return (
        <div className="rounded-lg border border-line bg-surface p-4">
            <p className="text-xs text-ink-muted">{label}</p>
            <p
                className={cn(
                    'mt-1 text-2xl font-semibold tabular-nums',
                    tone === 'coral' ? 'text-coral-ink' : 'text-ink',
                )}
            >
                {value}
            </p>
            <p className="mt-0.5 text-[13px] text-ink-muted">{hint}</p>
        </div>
    );
}

function StageList({
    title,
    icon: Icon,
    stages,
    today,
    empty,
}: {
    title: string;
    icon: typeof AlertTriangle;
    stages: Milestone[];
    today: string;
    empty: string;
}) {
    return (
        <Panel
            title={title}
            actions={
                <Icon
                    className={cn(
                        'size-4',
                        stages.length === 0
                            ? 'text-ink-muted'
                            : 'text-amber-ink',
                    )}
                    aria-hidden="true"
                />
            }
        >
            {stages.length === 0 ? (
                <p className="px-5 py-4 text-sm text-ink-muted">{empty}</p>
            ) : (
                <ul className="divide-y divide-line">
                    {stages.map((m) => (
                        <li key={m.id} className="px-5 py-2.5">
                            <div className="flex items-baseline justify-between gap-3">
                                <span className="min-w-0">
                                    <span className="block truncate text-sm text-ink">
                                        {m.name}
                                    </span>
                                    <span className="block truncate text-[13px] text-ink-muted">
                                        {m.project?.name ?? 'No project'}
                                        {m.contractor
                                            ? `, ${m.contractor.name}`
                                            : ''}
                                    </span>
                                </span>
                                <span
                                    className={cn(
                                        'shrink-0 text-[13px] tabular-nums',
                                        m.isLate
                                            ? 'text-coral-ink'
                                            : 'text-ink-muted',
                                    )}
                                >
                                    {dueText(m, today)}
                                </span>
                            </div>
                            <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-surface-sunken">
                                <div
                                    className={cn(
                                        'h-full rounded-full',
                                        progressTone(m),
                                    )}
                                    style={{ width: `${m.progress}%` }}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}
