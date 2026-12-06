import { Head, Link } from '@inertiajs/react';
import {
    BadgeCheck,
    CalendarClock,
    CircleAlert,
    ScrollText,
} from 'lucide-react';
import { GroupRow } from '@/components/platform/group-row';
import { Stat } from '@/components/platform/stat';
import { Button } from '@/components/ui/button';
import { EmptyState, PageHeader, Panel } from '@/design-system';
import {
    formatDate,
    formatINR,
    formatINRShort,
    formatTime,
} from '@/lib/format';
import { audit } from '@/routes/admin';
import { index as groupsIndex, show as groupShow } from '@/routes/admin/groups';
import { index as paymentsIndex } from '@/routes/admin/payments';
import type {
    AuditEntry,
    GroupSummary,
    Payment,
    PhaseValue,
} from '@/types/platform';

type Props = {
    phases: Record<PhaseValue, number>;
    totalGroups: number;
    mrr: number;
    revenue: { month: string; total: number }[];
    pendingPayments: Payment[];
    pendingCount: number;
    renewals: GroupSummary[];
    lapsed: GroupSummary[];
    planMix: { name: string; groups: number }[];
    activity: AuditEntry[];
};

export default function AdminDashboard({
    phases,
    totalGroups,
    mrr,
    revenue,
    pendingPayments,
    pendingCount,
    renewals,
    lapsed,
    planMix,
    activity,
}: Props) {
    const running = phases.active + phases.trial;
    const attention = phases.grace + phases.expired;
    const peak = Math.max(1, ...revenue.map((m) => m.total));
    const largestPlan = Math.max(1, ...planMix.map((p) => p.groups));

    return (
        <>
            <Head title="Platform overview" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Overview"
                    description="Every group on Irifly, what they pay and what needs you today."
                    actions={
                        <Button asChild>
                            <Link href={`${groupsIndex().url}?new=1`}>
                                Add group
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Stat
                        label="Monthly recurring revenue"
                        value={formatINRShort(mrr)}
                        hint="Paying groups, before GST. Yearly plans count as a twelfth."
                    />
                    <Stat
                        label="Groups"
                        value={totalGroups}
                        hint={`${phases.active} paying, ${phases.trial} on trial`}
                    />
                    <Stat
                        label="Need attention"
                        value={attention}
                        hint={`${phases.grace} in grace period, ${phases.expired} expired, ${phases.suspended} suspended`}
                    />
                    <Stat
                        label="Payments to verify"
                        value={pendingCount}
                        hint={
                            pendingCount > 0 ? (
                                <Link
                                    href={paymentsIndex()}
                                    className="font-medium text-tide-ink underline-offset-2 hover:underline"
                                >
                                    Check them now
                                </Link>
                            ) : (
                                'All caught up'
                            )
                        }
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Panel
                        title="Collected, last six months"
                        className="lg:col-span-2"
                    >
                        <div className="px-4 py-4">
                            <p className="mb-4 text-sm text-ink-muted">
                                Verified payments including GST. {running}{' '}
                                {running === 1 ? 'group is' : 'groups are'}{' '}
                                using Irifly today.
                            </p>
                            <ol
                                className="flex h-44 items-end gap-3"
                                aria-label="Payments collected by month"
                            >
                                {revenue.map((m) => (
                                    <li
                                        key={m.month}
                                        className="flex h-full flex-1 flex-col items-center justify-end gap-1.5"
                                    >
                                        <span className="text-xs text-ink tabular-nums">
                                            {m.total > 0
                                                ? formatINRShort(m.total)
                                                : ''}
                                        </span>
                                        <span
                                            className="w-full max-w-12 rounded-t-sm bg-tide"
                                            style={{
                                                height: `${Math.max(m.total > 0 ? 4 : 1, (m.total / peak) * 100)}%`,
                                                opacity: m.total > 0 ? 1 : 0.25,
                                            }}
                                            title={`${m.month}: ${formatINR(m.total)}`}
                                        />
                                        <span className="text-xs text-ink-muted">
                                            {m.month.split(' ')[0]}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </Panel>

                    <Panel title="Groups by plan">
                        {planMix.length === 0 ? (
                            <p className="px-4 py-6 text-sm text-ink-muted">
                                No plans yet.
                            </p>
                        ) : (
                            <ul className="flex flex-col gap-3 px-4 py-4">
                                {planMix.map((p) => (
                                    <li key={p.name} className="text-sm">
                                        <div className="flex justify-between">
                                            <span className="text-ink">
                                                {p.name}
                                            </span>
                                            <span className="text-ink-muted tabular-nums">
                                                {p.groups}
                                            </span>
                                        </div>
                                        <div className="mt-1 h-1.5 rounded-full bg-surface-sunken">
                                            <div
                                                className="h-full rounded-full bg-lagoon"
                                                style={{
                                                    width: `${(p.groups / largestPlan) * 100}%`,
                                                }}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Panel
                        title="Payments to verify"
                        actions={
                            <Button variant="ghost" size="sm" asChild>
                                <Link href={paymentsIndex()}>All payments</Link>
                            </Button>
                        }
                    >
                        {pendingPayments.length === 0 ? (
                            <EmptyState
                                icon={BadgeCheck}
                                title="Nothing to verify"
                                description="When a group pays by UPI and sends the reference, it shows here."
                            />
                        ) : (
                            <ul className="divide-y divide-line">
                                {pendingPayments.map((p) => (
                                    <li key={p.id}>
                                        <Link
                                            href={`${paymentsIndex().url}?q=${encodeURIComponent(p.reference)}`}
                                            className="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-surface-sunken"
                                        >
                                            <span className="min-w-0">
                                                <span className="block truncate font-medium text-ink">
                                                    {p.group?.name}
                                                </span>
                                                <span className="block truncate text-[13px] text-ink-muted">
                                                    {p.planName}, UTR{' '}
                                                    {p.transactionReference}
                                                </span>
                                            </span>
                                            <span className="shrink-0 font-medium tabular-nums">
                                                {formatINR(p.total)}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel title="Renewals in the next 14 days">
                        {renewals.length === 0 ? (
                            <EmptyState
                                icon={CalendarClock}
                                title="No renewals due"
                                description="Groups whose plan ends within two weeks show here."
                            />
                        ) : (
                            <ul className="divide-y divide-line">
                                {renewals.map((g) => (
                                    <GroupRow key={g.id} group={g} />
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel title="Lapsed groups">
                        {lapsed.length === 0 ? (
                            <EmptyState
                                icon={CircleAlert}
                                title="No lapsed groups"
                                description="Groups in their grace period or expired show here."
                            />
                        ) : (
                            <ul className="divide-y divide-line">
                                {lapsed.map((g) => (
                                    <GroupRow key={g.id} group={g} />
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <Panel
                    title="Recent activity"
                    actions={
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={audit()}>Audit log</Link>
                        </Button>
                    }
                >
                    {activity.length === 0 ? (
                        <EmptyState
                            icon={ScrollText}
                            title="No activity yet"
                            description="Changes to groups, plans and payments are recorded here."
                        />
                    ) : (
                        <ul className="divide-y divide-line">
                            {activity.map((a) => (
                                <li
                                    key={a.id}
                                    className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5 px-4 py-2.5 text-sm"
                                >
                                    <span className="min-w-0 text-ink">
                                        {a.summary}
                                        {a.group && (
                                            <>
                                                {' '}
                                                <Link
                                                    href={groupShow(a.group.id)}
                                                    className="text-tide-ink underline-offset-2 hover:underline"
                                                >
                                                    Open group
                                                </Link>
                                            </>
                                        )}
                                    </span>
                                    <span className="shrink-0 text-xs text-ink-muted">
                                        {a.by}, {formatDate(a.at)}{' '}
                                        {formatTime(a.at)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </>
    );
}
