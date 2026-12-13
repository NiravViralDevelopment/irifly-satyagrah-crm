import { Head, Link, router } from '@inertiajs/react';
import { PhoneCall, Search, Settings2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { CallRow } from '@/components/calls/call-row';
import { Tile } from '@/components/construction/tile';
import { TabBar } from '@/components/platform/tab-bar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    DataTable,
    EmptyState,
    OwnerAvatar,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
} from '@/design-system';
import type { Column } from '@/design-system';
import { answerRate, formatTalkTime, isProcessing } from '@/lib/calls';
import { formatDate } from '@/lib/format';
import { index as callsIndex } from '@/routes/calls';
import { edit as editTelephony } from '@/routes/telephony';
import type { Call, CallTeamRow, CallsPageProps } from '@/types/calls';

type Tab = 'all' | 'missed' | 'inbound' | 'outbound';

const periods = [
    { value: 'today', label: 'Today' },
    { value: 'week', label: 'Last 7 days' },
    { value: 'month', label: 'Last 30 days' },
    { value: 'all', label: 'All time' },
];

const periodWords: Record<string, string> = {
    today: 'today',
    week: 'in the last 7 days',
    month: 'in the last 30 days',
    all: 'so far',
};

const emptyCopy: Record<Tab, { title: string; description: string }> = {
    all: {
        title: 'No calls yet',
        description:
            'Press Call on a lead or customer. The call is recorded and shows here with a summary.',
    },
    missed: {
        title: 'No missed calls waiting',
        description:
            'Calls nobody answered show here until someone calls them back.',
    },
    inbound: {
        title: 'No incoming calls',
        description: 'Calls to your company number show here.',
    },
    outbound: {
        title: 'No outgoing calls',
        description: 'Calls your team makes from the CRM show here.',
    },
};

/** Group rows under a heading per day. */
function byDay(rows: Call[]): { day: string; rows: Call[] }[] {
    const groups: { day: string; rows: Call[] }[] = [];

    for (const row of rows) {
        const day = formatDate(row.startedAt);
        const last = groups[groups.length - 1];

        if (last && last.day === day) {
            last.rows.push(row);
        } else {
            groups.push({ day, rows: [row] });
        }
    }

    return groups;
}

const teamColumns: Column<CallTeamRow>[] = [
    {
        key: 'agent',
        header: 'Salesperson',
        cell: (r) => (
            <span className="flex items-center gap-2">
                <OwnerAvatar
                    initials={r.agent.initials}
                    name={r.agent.name}
                    avatar={r.agent.avatar}
                />
                <span className="font-medium text-ink">{r.agent.name}</span>
            </span>
        ),
    },
    {
        key: 'calls',
        header: 'Calls',
        align: 'right',
        cell: (r) => <span className="tabular-nums">{r.calls}</span>,
    },
    {
        key: 'outgoing',
        header: 'Made',
        align: 'right',
        cell: (r) => <span className="tabular-nums">{r.outgoing}</span>,
    },
    {
        key: 'answered',
        header: 'Answered',
        align: 'right',
        cell: (r) => (
            <span className="tabular-nums">
                {r.answered}{' '}
                <span className="text-ink-muted">
                    ({answerRate(r.answered, r.calls)}%)
                </span>
            </span>
        ),
    },
    {
        key: 'talk',
        header: 'Talk time',
        align: 'right',
        cell: (r) => (
            <span className="tabular-nums">
                {formatTalkTime(r.talkSeconds)}
            </span>
        ),
    },
];

function SetupBanner({ setup }: { setup: CallsPageProps['setup'] }) {
    if (setup.ready && setup.hasPhone) {
        return null;
    }

    const text = !setup.ready
        ? setup.canConfigure
            ? 'Connect your Exotel account so Call buttons ring through your company number and every call is recorded.'
            : 'Calling through the CRM is not set up yet. Ask an owner or admin to connect it in Settings.'
        : 'Your mobile is not on your profile, so the CRM cannot ring you. Ask an owner or admin to add it on the Team page.';

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber/40 bg-amber-soft px-4 py-3 text-sm text-amber-ink">
            <p>{text}</p>
            {!setup.ready && setup.canConfigure && (
                <Button variant="outline" size="sm" asChild>
                    <Link href={editTelephony()}>
                        <Settings2 />
                        Set up calling
                    </Link>
                </Button>
            )}
        </div>
    );
}

export default function CallsIndex({
    calls,
    counts,
    stats,
    team,
    filters,
    people,
    setup,
    can,
}: CallsPageProps) {
    const [q, setQ] = useState(filters.q);
    const tab = filters.tab as Tab;
    const busy = calls.data.some(isProcessing);

    // Recordings, transcripts and summaries arrive a minute or two after a call ends.
    useEffect(() => {
        if (!busy) {
            return;
        }

        const timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                router.reload({ only: ['calls'] });
            }
        }, 15_000);

        return () => window.clearInterval(timer);
    }, [busy]);

    const apply = (next: Partial<CallsPageProps['filters']>) =>
        router.get(
            callsIndex().url,
            Object.fromEntries(
                Object.entries({ ...filters, ...next }).filter(
                    ([k, v]) =>
                        v &&
                        !(k === 'tab' && v === 'all') &&
                        !(k === 'period' && v === 'week'),
                ),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const tabs = [
        { value: 'all', label: 'All', count: counts.all },
        {
            value: 'missed',
            label: 'Missed, not called back',
            count: counts.missed,
        },
        { value: 'inbound', label: 'Incoming', count: counts.inbound },
        { value: 'outbound', label: 'Outgoing', count: counts.outbound },
    ];
    const filtered = Boolean(filters.q || filters.agent);
    const empty = filtered
        ? {
              title: 'No calls match',
              description: 'Try another name or clear the filters.',
          }
        : emptyCopy[tab];
    const rate = answerRate(stats.answered, stats.calls);
    const when = periodWords[filters.period] ?? '';

    return (
        <>
            <Head title="Calls" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Calls"
                    description={`Calls made and received through your company number, ${when}.`}
                    actions={
                        setup.canConfigure && (
                            <Button variant="outline" asChild>
                                <Link href={editTelephony()}>
                                    <Settings2 />
                                    Settings
                                </Link>
                            </Button>
                        )
                    }
                />

                <SetupBanner setup={setup} />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <Tile
                        label="Calls"
                        value={String(stats.calls)}
                        hint={`${counts.outbound} made, ${counts.inbound} received`}
                    />
                    <Tile
                        label="Answered"
                        value={`${rate}%`}
                        hint={`${stats.answered} of ${stats.calls} calls`}
                    />
                    <Tile
                        label="Talk time"
                        value={formatTalkTime(stats.talkSeconds)}
                        hint={
                            stats.answered > 0
                                ? `About ${formatTalkTime(Math.round(stats.talkSeconds / stats.answered))} a call`
                                : 'On answered calls'
                        }
                    />
                    <Tile
                        label="Missed, waiting"
                        value={String(stats.missedWaiting)}
                        hint="Callers nobody has called back"
                        tone={stats.missedWaiting > 0 ? 'coral' : undefined}
                    />
                </div>

                {can.manage && team.length > 0 && (
                    <Panel title="By salesperson">
                        <DataTable
                            columns={teamColumns}
                            rows={team}
                            rowKey={(r) => String(r.agent.id)}
                            rowLabel={(r) => r.agent.name}
                            onOpen={(r) => apply({ agent: String(r.agent.id) })}
                        />
                    </Panel>
                )}

                <Panel>
                    <TabBar
                        label="Calls by kind"
                        tabs={tabs}
                        value={tab}
                        onChange={(t) => apply({ tab: t })}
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
                                placeholder="Search by name or mobile"
                                aria-label="Search calls"
                                className="pl-8"
                            />
                        </form>
                        {tab !== 'missed' && (
                            <SelectInput
                                aria-label="When"
                                wrapperClassName="w-40"
                                value={filters.period}
                                onChange={(e) =>
                                    apply({ period: e.target.value })
                                }
                                options={periods}
                            />
                        )}
                        {can.manage && (
                            <SelectInput
                                aria-label="Salesperson"
                                wrapperClassName="w-48"
                                value={filters.agent}
                                onChange={(e) =>
                                    apply({ agent: e.target.value })
                                }
                                placeholder="Everyone"
                                options={people.map((p) => ({
                                    value: String(p.id),
                                    label: p.name,
                                }))}
                            />
                        )}
                        {filtered && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setQ('');
                                    apply({ q: '', agent: '' });
                                }}
                            >
                                Clear
                            </Button>
                        )}
                    </div>

                    {calls.data.length === 0 ? (
                        <EmptyState
                            icon={PhoneCall}
                            title={empty.title}
                            description={empty.description}
                        />
                    ) : (
                        byDay(calls.data).map((group) => (
                            <section key={group.day} aria-label={group.day}>
                                <h2 className="border-b border-line bg-surface-sunken px-4 py-1.5 text-xs font-medium text-ink-muted">
                                    {group.day}
                                </h2>
                                <ul className="divide-y divide-line">
                                    {group.rows.map((c) => (
                                        <CallRow key={c.id} call={c} />
                                    ))}
                                </ul>
                            </section>
                        ))
                    )}
                    <Pagination page={calls} noun="calls" />
                </Panel>
            </div>
        </>
    );
}
