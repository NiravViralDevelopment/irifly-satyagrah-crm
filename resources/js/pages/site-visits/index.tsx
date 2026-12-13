import { Head, router } from '@inertiajs/react';
import { MapPin, MapPinPlus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Tile } from '@/components/construction/tile';
import { TabBar } from '@/components/platform/tab-bar';
import {
    CloseVisitDialog,
    VisitedDialog,
} from '@/components/site-visits/record-dialogs';
import { VisitRow } from '@/components/site-visits/visit-row';
import { VisitSheet } from '@/components/site-visits/visit-sheet';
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
import { visitsWord } from '@/lib/site-visits';
import { index as visitsIndex } from '@/routes/sitevisits';
import type {
    Agent,
    Paginated,
    SiteVisit,
    SiteVisitOptions,
} from '@/types/crm';

type Tab = 'to_update' | 'today' | 'upcoming' | 'done' | 'missed';

type Props = {
    visits: Paginated<SiteVisit>;
    counts: Record<Tab, number>;
    month: { visited: number; hot: number; noShow: number };
    filters: { tab: Tab; q: string; assignee: string; interest: string };
    team: Agent[];
    options: SiteVisitOptions;
    can: { manage: boolean };
    me: number;
};

const emptyCopy: Record<Tab, { title: string; description: string }> = {
    to_update: {
        title: 'Every visit is up to date',
        description: 'Visits whose time has passed without a result show here.',
    },
    today: {
        title: 'No visits today',
        description: 'Schedule one for a lead who is ready to see the site.',
    },
    upcoming: {
        title: 'Nothing planned yet',
        description: 'Visits planned for later days show here.',
    },
    done: {
        title: 'No visits recorded yet',
        description:
            'Visits marked as visited show here with what they thought.',
    },
    missed: {
        title: 'Nothing missed',
        description:
            'Visits where nobody came, or that were cancelled, show here.',
    },
};

/** Group rows under a heading per day. */
function byDay(rows: SiteVisit[]): { day: string; rows: SiteVisit[] }[] {
    const groups: { day: string; rows: SiteVisit[] }[] = [];

    for (const row of rows) {
        const day = formatDate(row.scheduledAt);
        const last = groups[groups.length - 1];

        if (last && last.day === day) {
            last.rows.push(row);
        } else {
            groups.push({ day, rows: [row] });
        }
    }

    return groups;
}

export default function SiteVisitsIndex({
    visits,
    counts,
    month,
    filters,
    team,
    options,
    can,
    me,
}: Props) {
    const [q, setQ] = useState(filters.q);
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<SiteVisit | null>(null);
    const [recording, setRecording] = useState<SiteVisit | null>(null);
    const [closing, setClosing] = useState<{
        visit: SiteVisit;
        status: 'no_show' | 'cancelled';
    } | null>(null);

    useEffect(() => {
        if (new URLSearchParams(window.location.search).get('new') === '1') {
            setAdding(true);
        }
    }, []);

    const apply = (next: Partial<Props['filters']>) =>
        router.get(
            visitsIndex().url,
            Object.fromEntries(
                Object.entries({ ...filters, ...next }).filter(([, v]) => v),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const tabs = [
        { value: 'today', label: 'Today', count: counts.today },
        { value: 'upcoming', label: 'Upcoming', count: counts.upcoming },
        { value: 'to_update', label: 'To update', count: counts.to_update },
        { value: 'done', label: 'Visited', count: counts.done },
        { value: 'missed', label: 'Missed', count: counts.missed },
    ];
    const filtered = Boolean(filters.q || filters.assignee || filters.interest);
    const empty = filtered
        ? {
              title: 'No visits match',
              description: 'Try another name or clear the filters.',
          }
        : emptyCopy[filters.tab];
    const conversion =
        month.visited > 0 ? Math.round((month.hot / month.visited) * 100) : 0;

    return (
        <>
            <Head title="Site visits" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Site visits"
                    description={`${visitsWord(counts.today)} today, ${counts.upcoming} coming up.`}
                    actions={
                        <Button onClick={() => setAdding(true)}>
                            <MapPinPlus />
                            Schedule visit
                        </Button>
                    }
                />

                <div className="grid grid-cols-3 gap-2 sm:gap-3">
                    <Tile
                        label="Visited this month"
                        value={String(month.visited)}
                        hint={
                            month.visited === 0
                                ? 'No visits recorded yet'
                                : `${month.hot} ready to book (${conversion}%)`
                        }
                    />
                    <Tile
                        label="Did not come this month"
                        value={String(month.noShow)}
                        hint="Call them to plan another day"
                        tone={month.noShow > 0 ? 'amber' : undefined}
                    />
                    <Tile
                        label="Waiting for a result"
                        value={String(counts.to_update)}
                        hint="Past visits nobody has recorded"
                        tone={counts.to_update > 0 ? 'coral' : undefined}
                    />
                </div>

                <Panel>
                    <TabBar
                        label="Site visits by when"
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
                                placeholder="Search by name, mobile or unit"
                                aria-label="Search site visits"
                                className="pl-8"
                            />
                        </form>
                        {filters.tab === 'done' && (
                            <SelectInput
                                aria-label="Interest"
                                wrapperClassName="w-40"
                                value={filters.interest}
                                onChange={(e) =>
                                    apply({ interest: e.target.value })
                                }
                                placeholder="Any interest"
                                options={options.interests}
                            />
                        )}
                        {can.manage && (
                            <SelectInput
                                aria-label="Who takes them"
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
                                        visitsIndex().url,
                                        { tab: filters.tab },
                                        { replace: true },
                                    );
                                }}
                            >
                                Clear
                            </Button>
                        )}
                    </div>

                    {visits.data.length === 0 ? (
                        <EmptyState
                            icon={MapPin}
                            title={empty.title}
                            description={empty.description}
                            action={
                                !filtered &&
                                (filters.tab === 'today' ||
                                    filters.tab === 'upcoming') && (
                                    <Button
                                        variant="outline"
                                        onClick={() => setAdding(true)}
                                    >
                                        <MapPinPlus />
                                        Schedule visit
                                    </Button>
                                )
                            }
                        />
                    ) : (
                        byDay(visits.data).map((group) => (
                            <section key={group.day} aria-label={group.day}>
                                <h2 className="border-b border-line bg-surface-sunken px-4 py-1.5 text-xs font-medium text-ink-muted">
                                    {group.day}
                                </h2>
                                <ul className="divide-y divide-line">
                                    {group.rows.map((v) => (
                                        <VisitRow
                                            key={v.id}
                                            visit={v}
                                            onDone={() => setRecording(v)}
                                            onEdit={() => setEditing(v)}
                                            onNoShow={() =>
                                                setClosing({
                                                    visit: v,
                                                    status: 'no_show',
                                                })
                                            }
                                            onCancel={() =>
                                                setClosing({
                                                    visit: v,
                                                    status: 'cancelled',
                                                })
                                            }
                                        />
                                    ))}
                                </ul>
                            </section>
                        ))
                    )}
                    <Pagination page={visits} noun="visits" />
                </Panel>
            </div>

            <VisitSheet
                key={editing ? `edit-${editing.id}` : adding ? 'new' : 'closed'}
                open={adding || editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAdding(false);
                        setEditing(null);
                    }
                }}
                visit={editing}
                team={team}
                canAssign={can.manage}
            />
            {recording && (
                <VisitedDialog
                    visit={recording}
                    options={options}
                    onOpenChange={(open) => !open && setRecording(null)}
                />
            )}
            {closing && (
                <CloseVisitDialog
                    visit={closing.visit}
                    status={closing.status}
                    onOpenChange={(open) => !open && setClosing(null)}
                />
            )}
        </>
    );
}
