import { Head, router } from '@inertiajs/react';
import { Building, Plus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { GroupCreateSheet } from '@/components/admin/group-create-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    DataTable,
    EmptyState,
    PageHeader,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import { formatDate } from '@/lib/format';
import { describeEnd, usage } from '@/lib/platform';
import { index as groupsIndex, show as groupShow } from '@/routes/admin/groups';
import type { GroupSummary, Plan, PlatformOptions } from '@/types/platform';

type Props = {
    groups: GroupSummary[];
    filters: { q?: string; plan?: string; phase?: string };
    plans: Plan[];
    options: PlatformOptions;
    defaults: { trialDays: number; gstPercent: number };
};

const phases = [
    { value: 'trial', label: 'Free trial' },
    { value: 'active', label: 'Active' },
    { value: 'grace', label: 'Grace period' },
    { value: 'expired', label: 'Expired' },
    { value: 'suspended', label: 'Suspended' },
    { value: 'cancelled', label: 'Cancelled' },
];

export default function GroupsIndex({
    groups,
    filters,
    plans,
    options,
    defaults,
}: Props) {
    const [creating, setCreating] = useState(false);
    const [q, setQ] = useState(filters.q ?? '');

    useEffect(() => {
        if (new URLSearchParams(window.location.search).get('new') === '1') {
            setCreating(true);
        }
    }, []);

    const apply = (next: Partial<Props['filters']>) => {
        const merged = { ...filters, ...next };
        router.get(
            groupsIndex().url,
            Object.fromEntries(Object.entries(merged).filter(([, v]) => v)),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const filtered = Boolean(filters.q || filters.plan || filters.phase);

    const columns: Column<GroupSummary>[] = [
        {
            key: 'group',
            header: 'Group',
            className: 'min-w-56',
            cell: (g) => (
                <div className="min-w-0">
                    <span className="font-medium text-ink">{g.name}</span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {[g.city, g.email].filter(Boolean).join(', ') ||
                            'No contact details'}
                    </span>
                </div>
            ),
        },
        {
            key: 'plan',
            header: 'Plan',
            cell: (g) => (
                <div>
                    <span className="text-ink">
                        {g.plan?.name ?? 'No plan'}
                    </span>
                    <span className="block text-[13px] text-ink-muted">
                        {g.billingCycle.label}
                    </span>
                </div>
            ),
        },
        {
            key: 'status',
            header: 'Subscription',
            cell: (g) => (
                <div className="flex flex-col items-start gap-0.5">
                    <StatusBadge tone={g.subscription.tone}>
                        {g.subscription.label}
                    </StatusBadge>
                    <span className="text-xs text-ink-muted">
                        {g.subscription.endsAt
                            ? `${describeEnd(g.subscription)}, ${formatDate(g.subscription.endsAt)}`
                            : 'No end date'}
                    </span>
                </div>
            ),
        },
        {
            key: 'users',
            header: 'Users',
            className: 'hidden md:table-cell whitespace-nowrap',
            cell: (g) => (
                <span className="tabular-nums">
                    {usage(g.users, g.userLimit)}
                </span>
            ),
        },
        {
            key: 'projects',
            header: 'Projects',
            className: 'hidden lg:table-cell whitespace-nowrap',
            cell: (g) => (
                <span className="tabular-nums">
                    {usage(g.projects, g.projectLimit)}
                </span>
            ),
        },
        {
            key: 'active',
            header: 'Last sign-in',
            className: 'hidden xl:table-cell whitespace-nowrap',
            cell: (g) =>
                g.lastActiveAt ? (
                    formatDate(g.lastActiveAt)
                ) : (
                    <span className="text-ink-muted">Never</span>
                ),
        },
    ];

    return (
        <>
            <Head title="Groups" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Groups"
                    count={groups.length}
                    description="Each group is one customer company with its own team, projects and data."
                    actions={
                        <Button onClick={() => setCreating(true)}>
                            <Plus />
                            Add group
                        </Button>
                    }
                />

                <Panel>
                    <div className="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                        <form
                            className="relative min-w-56 flex-1"
                            onSubmit={(e) => {
                                e.preventDefault();
                                apply({ q });
                            }}
                        >
                            <Search
                                className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-ink-muted"
                                aria-hidden="true"
                            />
                            <Input
                                type="search"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Search by name, city, email or a user's email"
                                aria-label="Search groups"
                                className="pl-8"
                            />
                        </form>
                        <SelectInput
                            aria-label="Plan"
                            wrapperClassName="w-44"
                            value={filters.plan ?? ''}
                            onChange={(e) => apply({ plan: e.target.value })}
                            placeholder="All plans"
                            options={plans.map((p) => ({
                                value: String(p.id),
                                label: p.name,
                            }))}
                        />
                        <SelectInput
                            aria-label="Subscription"
                            wrapperClassName="w-44"
                            value={filters.phase ?? ''}
                            onChange={(e) => apply({ phase: e.target.value })}
                            placeholder="Any subscription"
                            options={phases}
                        />
                        {filtered && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setQ('');
                                    router.get(
                                        groupsIndex().url,
                                        {},
                                        { replace: true },
                                    );
                                }}
                            >
                                Clear
                            </Button>
                        )}
                    </div>

                    <DataTable
                        columns={columns}
                        rows={groups}
                        rowKey={(g) => String(g.id)}
                        rowLabel={(g) => g.name}
                        onOpen={(g) => router.visit(groupShow(g.id).url)}
                        empty={
                            <EmptyState
                                icon={Building}
                                title={
                                    filtered
                                        ? 'No groups match'
                                        : 'No groups yet'
                                }
                                description={
                                    filtered
                                        ? 'Try another name or clear the filters.'
                                        : 'Add the first customer group after taking their first payment.'
                                }
                                action={
                                    !filtered && (
                                        <Button
                                            onClick={() => setCreating(true)}
                                        >
                                            <Plus />
                                            Add group
                                        </Button>
                                    )
                                }
                            />
                        }
                    />
                </Panel>
            </div>

            <GroupCreateSheet
                open={creating}
                onOpenChange={setCreating}
                plans={plans}
                options={options}
                defaults={defaults}
            />
        </>
    );
}
