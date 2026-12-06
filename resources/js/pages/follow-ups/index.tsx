import { Head, router } from '@inertiajs/react';
import { CalendarCheck, CalendarPlus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { CompleteDialog } from '@/components/follow-ups/complete-dialog';
import { FollowUpRow, typeWord } from '@/components/follow-ups/follow-up-row';
import { FollowUpSheet } from '@/components/follow-ups/follow-up-sheet';
import { TabBar } from '@/components/platform/tab-bar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
} from '@/design-system';
import { formatDate } from '@/lib/format';
import { destroy, index as followUpsIndex } from '@/routes/followups';
import type { Agent, FollowUp, FollowUpOptions, Paginated } from '@/types/crm';

type Tab = 'overdue' | 'today' | 'upcoming' | 'done';

type Props = {
    followUps: Paginated<FollowUp>;
    counts: Record<Tab, number>;
    filters: { tab: Tab; q: string; assignee: string; type: string };
    team: Agent[];
    options: FollowUpOptions;
    can: { manage: boolean };
    me: number;
};

const emptyCopy: Record<Tab, { title: string; description: string }> = {
    overdue: {
        title: 'Nothing overdue',
        description: 'Every follow-up is on time.',
    },
    today: {
        title: 'Nothing due today',
        description: 'Plan one for a lead or customer you want to hear from.',
    },
    upcoming: {
        title: 'Nothing planned yet',
        description: 'Follow-ups you plan for later days show here.',
    },
    done: {
        title: 'None done yet',
        description: 'Follow-ups marked done show here with what happened.',
    },
};

/** Group rows under a heading per day, so a long list reads like a diary. */
function byDay(
    rows: FollowUp[],
    tab: Tab,
): { day: string; rows: FollowUp[] }[] {
    const groups: { day: string; rows: FollowUp[] }[] = [];

    for (const row of rows) {
        const day = formatDate(
            tab === 'done' ? (row.completedAt ?? row.dueAt) : row.dueAt,
        );
        const last = groups[groups.length - 1];

        if (last && last.day === day) {
            last.rows.push(row);
        } else {
            groups.push({ day, rows: [row] });
        }
    }

    return groups;
}

export default function FollowUpsIndex({
    followUps,
    counts,
    filters,
    team,
    options,
    can,
    me,
}: Props) {
    const [q, setQ] = useState(filters.q);
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<FollowUp | null>(null);
    const [completing, setCompleting] = useState<FollowUp | null>(null);
    const [cancelling, setCancelling] = useState<FollowUp | null>(null);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        if (new URLSearchParams(window.location.search).get('new') === '1') {
            setAdding(true);
        }
    }, []);

    const apply = (next: Partial<Props['filters']>) =>
        router.get(
            followUpsIndex().url,
            Object.fromEntries(
                Object.entries({ ...filters, ...next }).filter(([, v]) => v),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const tabs = [
        { value: 'overdue', label: 'Overdue', count: counts.overdue },
        { value: 'today', label: 'Today', count: counts.today },
        { value: 'upcoming', label: 'Upcoming', count: counts.upcoming },
        { value: 'done', label: 'Done', count: counts.done },
    ];
    const filtered = Boolean(filters.q || filters.assignee || filters.type);
    const empty = filtered
        ? {
              title: 'No follow-ups match',
              description: 'Try another name or clear the filters.',
          }
        : emptyCopy[filters.tab];

    return (
        <>
            <Head title="Follow-ups" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Follow-ups"
                    description={
                        counts.overdue > 0
                            ? `${counts.overdue} overdue and ${counts.today} due today.`
                            : `${counts.today} due today, ${counts.upcoming} coming up.`
                    }
                    actions={
                        <Button onClick={() => setAdding(true)}>
                            <CalendarPlus />
                            Schedule follow-up
                        </Button>
                    }
                />

                <Panel>
                    <TabBar
                        label="Follow-ups by when"
                        tabs={tabs}
                        value={filters.tab}
                        onChange={(tab) => apply({ tab: tab as Tab })}
                    />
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
                                placeholder="Search by name, mobile or note"
                                aria-label="Search follow-ups"
                                className="pl-8"
                            />
                        </form>
                        <SelectInput
                            aria-label="How"
                            wrapperClassName="w-36"
                            value={filters.type}
                            onChange={(e) => apply({ type: e.target.value })}
                            placeholder="Any way"
                            options={options.types}
                        />
                        {can.manage && (
                            <SelectInput
                                aria-label="Who follows up"
                                wrapperClassName="w-48"
                                value={filters.assignee}
                                onChange={(e) =>
                                    apply({ assignee: e.target.value })
                                }
                                placeholder="Everyone"
                                options={[
                                    { value: 'me', label: 'Mine' },
                                    ...team
                                        .filter((t) => t.id !== me)
                                        .map((t) => ({
                                            value: String(t.id),
                                            label: t.name,
                                        })),
                                ]}
                            />
                        )}
                        {filtered && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setQ('');
                                    router.get(
                                        followUpsIndex().url,
                                        { tab: filters.tab },
                                        { replace: true },
                                    );
                                }}
                            >
                                Clear
                            </Button>
                        )}
                    </div>

                    {followUps.data.length === 0 ? (
                        <EmptyState
                            icon={CalendarCheck}
                            title={empty.title}
                            description={empty.description}
                            action={
                                !filtered &&
                                filters.tab !== 'done' && (
                                    <Button
                                        variant="outline"
                                        onClick={() => setAdding(true)}
                                    >
                                        <CalendarPlus />
                                        Schedule follow-up
                                    </Button>
                                )
                            }
                        />
                    ) : (
                        byDay(followUps.data, filters.tab).map((group) => (
                            <section key={group.day} aria-label={group.day}>
                                <h2 className="border-b border-line bg-surface-sunken px-4 py-1.5 text-xs font-medium text-ink-muted">
                                    {group.day}
                                </h2>
                                <ul className="divide-y divide-line">
                                    {group.rows.map((f) => (
                                        <FollowUpRow
                                            key={f.id}
                                            followUp={f}
                                            onDone={() => setCompleting(f)}
                                            onEdit={() => setEditing(f)}
                                            onCancel={() => setCancelling(f)}
                                        />
                                    ))}
                                </ul>
                            </section>
                        ))
                    )}
                    <Pagination page={followUps} noun="follow-ups" />
                </Panel>
            </div>

            <FollowUpSheet
                key={editing ? `edit-${editing.id}` : adding ? 'new' : 'closed'}
                open={adding || editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAdding(false);
                        setEditing(null);
                    }
                }}
                followUp={editing}
                team={team}
                canAssign={can.manage}
                options={options}
            />
            {completing && (
                <CompleteDialog
                    followUp={completing}
                    options={options}
                    onOpenChange={(open) => !open && setCompleting(null)}
                />
            )}
            <ConfirmDialog
                open={cancelling !== null}
                onOpenChange={(open) => !open && setCancelling(null)}
                title="Cancel this follow-up?"
                description={`The ${cancelling ? typeWord(cancelling.type) : 'follow-up'} with ${cancelling?.subject?.name ?? 'them'} is removed from the list. Their timeline keeps the history.`}
                confirmLabel="Cancel follow-up"
                processing={busy}
                onConfirm={() => {
                    if (!cancelling) {
                        return;
                    }

                    setBusy(true);
                    router.delete(destroy(cancelling.id).url, {
                        preserveScroll: true,
                        onSuccess: () => setCancelling(null),
                        onFinish: () => setBusy(false),
                    });
                }}
            />
        </>
    );
}
