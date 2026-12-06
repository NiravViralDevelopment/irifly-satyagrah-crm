import { Head, Link, router } from '@inertiajs/react';
import { CalendarCheck } from 'lucide-react';
import {
    DataTable,
    EmptyState,
    OwnerAvatar,
    PageHeader,
    Panel,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import { describeFollowUp, formatBudget, formatPhoneIN } from '@/lib/format';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as leadsIndex, show as leadShow } from '@/routes/leads';
import type { DashboardProps, Lead } from '@/types/crm';

const followUpColumns: Column<Lead>[] = [
    {
        key: 'lead',
        header: 'Lead',
        className: 'min-w-44 whitespace-nowrap',
        cell: (l) => (
            <>
                <span className="font-medium text-ink">{l.name}</span>
                <span className="block text-[13px] text-ink-muted tabular-nums">
                    {formatPhoneIN(l.mobile)}
                </span>
            </>
        ),
    },
    {
        key: 'property',
        header: 'Looking for',
        className: 'hidden md:table-cell',
        cell: (l) => l.interestedProperty ?? l.category?.label ?? '',
    },
    {
        key: 'budget',
        header: 'Budget',
        align: 'right',
        className: 'hidden sm:table-cell',
        cell: (l) => formatBudget(l.budgetFrom, l.budgetTo) ?? '',
    },
    {
        key: 'status',
        header: 'Status',
        cell: (l) => (
            <StatusBadge tone={l.status.tone}>{l.status.label}</StatusBadge>
        ),
    },
    {
        key: 'due',
        header: 'Follow-up',
        cell: (l) => {
            const f = describeFollowUp(l.nextFollowUpAt ?? l.createdAt);

            return (
                <span
                    className={cn(
                        'tabular-nums',
                        f.overdue && 'font-medium text-coral-ink',
                    )}
                >
                    {f.text}
                </span>
            );
        },
    },
    {
        key: 'agent',
        header: 'Agent',
        cell: (l) =>
            l.assignee ? (
                <OwnerAvatar
                    initials={l.assignee.initials}
                    name={l.assignee.name}
                />
            ) : (
                <span className="text-[13px] text-ink-muted">Unassigned</span>
            ),
    },
];

export default function Dashboard({
    period,
    stats,
    pipeline,
    sources,
    followUps,
}: DashboardProps) {
    const maxStage = Math.max(1, ...pipeline.map((s) => s.count));
    const maxSource = Math.max(1, ...sources.map((s) => s.count));

    return (
        <>
            <Head title="Dashboard" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Dashboard"
                    description={`${period}, your leads`}
                />

                <dl className="grid divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                    {stats.map((s) => (
                        <div key={s.label} className="px-5 py-4">
                            <dt className="text-xs font-medium text-ink-muted">
                                {s.label}
                            </dt>
                            <dd className="mt-1 text-[28px] leading-8 font-medium tracking-[-0.01em] text-ink tabular-nums">
                                {s.value}
                            </dd>
                            <dd className="mt-0.5 text-[13px] text-ink-muted">
                                {s.hint}
                            </dd>
                        </div>
                    ))}
                </dl>

                <div className="grid items-start gap-6 lg:grid-cols-2">
                    <Panel title="Pipeline" bodyClassName="px-5 py-4">
                        <ul className="flex flex-col gap-2.5">
                            {pipeline.map((s) => (
                                <li key={s.value}>
                                    <Link
                                        href={leadsIndex({
                                            query: { status: s.value },
                                        })}
                                        className="grid grid-cols-[104px_1fr_32px] items-center gap-3 rounded-sm text-sm hover:text-ink"
                                    >
                                        <span className="text-ink-muted">
                                            {s.label}
                                        </span>
                                        <span className="h-1.5 overflow-hidden rounded-full bg-surface-sunken">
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
                    </Panel>

                    <Panel title="Lead sources" bodyClassName="px-5 py-4">
                        {sources.length === 0 ? (
                            <p className="text-sm text-ink-muted">
                                Sources appear here once you add leads.
                            </p>
                        ) : (
                            <ul className="flex flex-col gap-2.5">
                                {sources.map((s) => (
                                    <li
                                        key={s.label}
                                        className="grid grid-cols-[120px_1fr_32px] items-center gap-3 text-sm"
                                    >
                                        <span className="text-ink-muted">
                                            {s.label}
                                        </span>
                                        <span className="h-1.5 overflow-hidden rounded-full bg-surface-sunken">
                                            <span
                                                className="block h-full rounded-full bg-lagoon"
                                                style={{
                                                    width: `${(s.count / maxSource) * 100}%`,
                                                }}
                                            />
                                        </span>
                                        <span className="text-right font-medium text-ink tabular-nums">
                                            {s.count}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <Panel
                    title="Follow-ups due"
                    actions={
                        <Link
                            href={leadsIndex({
                                query: { followup: 'overdue' },
                            })}
                            className="text-sm font-medium text-tide-ink hover:underline"
                        >
                            See overdue leads
                        </Link>
                    }
                >
                    <DataTable
                        columns={followUpColumns}
                        rows={followUps}
                        rowKey={(l) => String(l.id)}
                        rowLabel={(l) => l.name}
                        onOpen={(l) => router.visit(leadShow(l.id).url)}
                        empty={
                            <EmptyState
                                icon={CalendarCheck}
                                title="No follow-ups due"
                                description="Overdue follow-ups and those due today appear here."
                            />
                        }
                    />
                </Panel>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
