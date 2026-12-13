import { Head, router } from '@inertiajs/react';
import { Medal, Trophy } from 'lucide-react';
import { TabBar } from '@/components/platform/tab-bar';
import {
    EmptyState,
    OwnerAvatar,
    PageHeader,
    Panel,
    SelectInput,
} from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import { leaderboard } from '@/routes';
import type { Option } from '@/types/crm';

type Measure =
    | 'value'
    | 'bookings'
    | 'converted'
    | 'visits'
    | 'worked'
    | 'calls';

type Person = {
    id: number;
    name: string;
    initials: string;
    avatar: string | null;
    role: string | null;
    isYou: boolean;
    rank: number | null;
    leads: number;
    worked: number;
    visits: number;
    calls: number;
    converted: number;
    conversion: number;
    bookings: number;
    value: number;
};

type Props = {
    scope: string | null;
    period: { value: string; label: string; description: string };
    periods: Option[];
    by: Measure;
    measures: { value: Measure; label: string }[];
    people: Person[];
    totals: {
        leads: number;
        converted: number;
        visits: number;
        bookings: number;
        value: number;
    };
};

const show = (m: Measure, p: Person): string =>
    m === 'value'
        ? p.value > 0
            ? formatINRShort(p.value)
            : '-'
        : String(p[m]);

const medal = ['text-amber', 'text-ink-muted', 'text-coral'];

/** Everyone in the group ranked on one measure for the period. */
export default function Leaderboard({
    scope,
    period,
    periods,
    by,
    measures,
    people,
}: Props) {
    const has = (m: Measure) => measures.some((x) => x.value === m);
    const go = (next: { by?: string; range?: string }) =>
        router.get(
            leaderboard().url,
            { by, range: period.value, ...next },
            { preserveScroll: true, preserveState: true, replace: true },
        );
    const podium = people
        .filter((p) => p.rank !== null && p.rank <= 3)
        .slice(0, 3);
    const label = measures.find((m) => m.value === by)?.label ?? '';

    const columns: {
        key: Measure | 'leads' | 'conversion';
        header: string;
        cell: (p: Person) => string;
    }[] = [
        { key: 'leads', header: 'New leads', cell: (p) => String(p.leads) },
        {
            key: 'worked',
            header: 'Leads worked',
            cell: (p) => String(p.worked),
        },
        ...(has('calls')
            ? [
                  {
                      key: 'calls' as const,
                      header: 'Calls',
                      cell: (p: Person) => String(p.calls),
                  },
              ]
            : []),
        ...(has('visits')
            ? [
                  {
                      key: 'visits' as const,
                      header: 'Site visits',
                      cell: (p: Person) => String(p.visits),
                  },
              ]
            : []),
        {
            key: 'converted',
            header: 'Converted',
            cell: (p) => String(p.converted),
        },
        {
            key: 'conversion',
            header: 'Converted %',
            cell: (p) => `${p.conversion}%`,
        },
        ...(has('value')
            ? [
                  {
                      key: 'bookings' as const,
                      header: 'Bookings',
                      cell: (p: Person) => String(p.bookings),
                  },
                  {
                      key: 'value' as const,
                      header: 'Sales value',
                      cell: (p: Person) => show('value', p),
                  },
              ]
            : []),
    ];

    return (
        <>
            <Head title="Leaderboard" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Leaderboard"
                    description={`${scope ?? 'All projects'}, ${period.description}`}
                    actions={
                        <SelectInput
                            aria-label="Period"
                            value={period.value}
                            onChange={(e) => go({ range: e.target.value })}
                            options={periods}
                            className="w-auto min-w-44"
                        />
                    }
                />

                {podium.length > 0 && (
                    <div className="grid gap-3 sm:grid-cols-3">
                        {podium.map((p) => (
                            <div
                                key={p.id}
                                className={cn(
                                    'flex items-center gap-3 rounded-lg border bg-surface p-4',
                                    p.rank === 1
                                        ? 'border-amber'
                                        : 'border-line',
                                )}
                            >
                                <span className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-surface-sunken text-sm font-semibold text-ink">
                                    {p.avatar ? (
                                        <img
                                            src={p.avatar}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <span aria-hidden="true">
                                            {p.initials}
                                        </span>
                                    )}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate font-medium text-ink">
                                        {p.name}
                                        {p.isYou && (
                                            <span className="ml-1 text-[13px] font-normal text-ink-muted">
                                                (you)
                                            </span>
                                        )}
                                    </p>
                                    <p className="text-[13px] text-ink-muted">
                                        {label}:{' '}
                                        <span className="font-medium text-ink tabular-nums">
                                            {show(by, p)}
                                        </span>
                                    </p>
                                </div>
                                {p.rank === 1 ? (
                                    <Trophy
                                        className="size-6 text-amber"
                                        aria-label="First"
                                    />
                                ) : (
                                    <Medal
                                        className={cn(
                                            'size-6',
                                            medal[(p.rank ?? 1) - 1],
                                        )}
                                        aria-label={
                                            p.rank === 2 ? 'Second' : 'Third'
                                        }
                                    />
                                )}
                            </div>
                        ))}
                    </div>
                )}

                <Panel>
                    <TabBar
                        label="Rank by"
                        tabs={measures}
                        value={by}
                        onChange={(value) => go({ by: value })}
                    />
                    {people.length === 0 ? (
                        <EmptyState
                            icon={Trophy}
                            title="Nobody on the board yet"
                            description="Leads, visits and bookings recorded in the period will rank the team here."
                        />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-line text-left text-xs text-ink-muted">
                                        <th
                                            scope="col"
                                            className="w-12 px-5 py-2.5 font-medium"
                                        >
                                            #
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2.5 font-medium"
                                        >
                                            Person
                                        </th>
                                        {columns.map((c) => (
                                            <th
                                                key={c.key}
                                                scope="col"
                                                className={cn(
                                                    'px-3 py-2.5 text-right font-medium whitespace-nowrap last:pr-5',
                                                    c.key === by && 'text-ink',
                                                )}
                                            >
                                                {c.header}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {people.map((p) => (
                                        <tr
                                            key={p.id}
                                            className={cn(
                                                'border-b border-line last:border-0',
                                                p.isYou && 'bg-tide-soft/40',
                                            )}
                                        >
                                            <td className="px-5 py-2.5 text-ink-muted tabular-nums">
                                                {p.rank ?? '-'}
                                            </td>
                                            <th
                                                scope="row"
                                                className="px-3 py-2.5 text-left font-normal"
                                            >
                                                <span className="flex items-center gap-2.5">
                                                    <OwnerAvatar
                                                        name={p.name}
                                                        initials={p.initials}
                                                        avatar={p.avatar}
                                                    />
                                                    <span className="min-w-0">
                                                        <span className="block truncate font-medium text-ink">
                                                            {p.name}
                                                            {p.isYou && (
                                                                <span className="ml-1.5 text-[13px] font-normal text-ink-muted">
                                                                    (you)
                                                                </span>
                                                            )}
                                                        </span>
                                                        {p.role && (
                                                            <span className="block text-[13px] text-ink-muted">
                                                                {p.role}
                                                            </span>
                                                        )}
                                                    </span>
                                                </span>
                                            </th>
                                            {columns.map((c) => (
                                                <td
                                                    key={c.key}
                                                    className={cn(
                                                        'px-3 py-2.5 text-right tabular-nums last:pr-5',
                                                        c.key === by
                                                            ? 'font-semibold text-ink'
                                                            : 'text-ink',
                                                    )}
                                                >
                                                    {c.cell(p)}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                        New leads are those assigned that came in during the
                        period. Leads worked counts leads with a call, note,
                        status change or follow-up by the person. Converted % is
                        converted against new leads.
                    </p>
                </Panel>
            </div>
        </>
    );
}
