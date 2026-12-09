import { Panel } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ReportPeriod, TeamData, TeamRow } from '@/types/reports';
import { DownloadButton } from './download-button';

type Col = {
    key: string;
    header: string;
    cell: (r: TeamRow) => string | number;
    late?: (r: TeamRow) => boolean;
};

/** What each person did in the period; agents see their own row. */
export function TeamReport({
    data,
    period,
}: {
    data: TeamData;
    period: ReportPeriod;
}) {
    const cols: Col[] = [
        { key: 'new', header: 'New leads', cell: (r) => r.newLeads },
        { key: 'won', header: 'Converted', cell: (r) => r.converted },
        { key: 'open', header: 'Open now', cell: (r) => r.openLeads },
    ];

    if (data.has.followUps) {
        cols.push(
            {
                key: 'fu',
                header: 'Follow-ups done',
                cell: (r) => r.followUpsDone,
            },
            {
                key: 'late',
                header: 'Overdue now',
                cell: (r) => r.followUpsLate,
                late: (r) => r.followUpsLate > 0,
            },
        );
    }

    if (data.has.tasks) {
        cols.push({
            key: 'tasks',
            header: 'Tasks done',
            cell: (r) => r.tasksDone,
        });
    }

    if (data.has.sales) {
        cols.push(
            { key: 'sales', header: 'Sales', cell: (r) => r.sales },
            {
                key: 'value',
                header: 'Sales value',
                cell: (r) =>
                    r.salesValue > 0 ? formatINRShort(r.salesValue) : '—',
            },
        );
    }

    return (
        <Panel
            title={`The team, ${period.label.toLowerCase()}`}
            actions={<DownloadButton file="team" range={period.value} />}
        >
            <div className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b border-line text-left text-xs text-ink-muted">
                            <th scope="col" className="px-5 py-2.5 font-medium">
                                Person
                            </th>
                            {cols.map((c) => (
                                <th
                                    key={c.key}
                                    scope="col"
                                    className="px-3 py-2.5 text-right font-medium whitespace-nowrap last:pr-5"
                                >
                                    {c.header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {data.people.map((p) => (
                            <tr
                                key={p.id}
                                className="border-b border-line last:border-0"
                            >
                                <th
                                    scope="row"
                                    className="px-5 py-2.5 text-left font-normal"
                                >
                                    <span className="block font-medium text-ink">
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
                                </th>
                                {cols.map((c) => (
                                    <td
                                        key={c.key}
                                        className={cn(
                                            'px-3 py-2.5 text-right tabular-nums last:pr-5',
                                            c.late?.(p) &&
                                                'font-medium text-coral-ink',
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
            <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                New leads are those assigned in the period. Converted counts
                every lead converted in the period, whenever it came in.
            </p>
        </Panel>
    );
}
