import { UserPlus } from 'lucide-react';
import { Tile } from '@/components/construction/tile';
import { type Column, DataTable, EmptyState, Panel } from '@/design-system';
import { describeChange } from '@/lib/dashboard';
import type { LeadsData, ReportPeriod } from '@/types/reports';
import { BarList } from './bar-list';
import { DownloadButton } from './download-button';

type Source = LeadsData['sources'][number];

/** Where the period's leads came from and how they turned out. */
export function LeadsReport({
    data,
    period,
}: {
    data: LeadsData;
    period: ReportPeriod;
}) {
    const { summary } = data;
    const change = describeChange(
        summary.newLeads,
        summary.previousNewLeads,
        period.previousLabel,
    );

    const columns: Column<Source>[] = [
        {
            key: 'source',
            header: 'Source',
            cell: (s) => (
                <span className="font-medium text-ink">{s.label}</span>
            ),
        },
        { key: 'leads', header: 'Leads', align: 'right', cell: (s) => s.leads },
        {
            key: 'open',
            header: 'Still open',
            align: 'right',
            cell: (s) => s.open,
        },
        {
            key: 'converted',
            header: 'Converted',
            align: 'right',
            cell: (s) => s.converted,
        },
        { key: 'lost', header: 'Lost', align: 'right', cell: (s) => s.lost },
        {
            key: 'conversion',
            header: 'Converted %',
            align: 'right',
            cell: (s) => `${s.conversion}%`,
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <Tile
                    label="New leads"
                    value={summary.newLeads.toLocaleString('en-IN')}
                    hint={change.text}
                />
                <Tile
                    label="Converted"
                    value={summary.converted.toLocaleString('en-IN')}
                    hint={
                        summary.daysToConvert === null
                            ? 'None converted in the period'
                            : `${summary.daysToConvert} days from enquiry on average`
                    }
                />
                <Tile
                    label="Lost"
                    value={summary.lost.toLocaleString('en-IN')}
                    hint="Marked lost in the period"
                    tone={
                        summary.lost > summary.converted ? 'coral' : undefined
                    }
                />
                <Tile
                    label="Win rate"
                    value={`${summary.winRate}%`}
                    hint="Of the leads closed, how many were won"
                />
            </div>

            <Panel
                title="Where leads came from"
                actions={<DownloadButton file="leads" range={period.value} />}
            >
                <DataTable
                    columns={columns}
                    rows={data.sources}
                    rowKey={(s) => s.value}
                    empty={
                        <EmptyState
                            icon={UserPlus}
                            title="No leads in this period"
                            description="Leads added in the period show here by source, with how many have converted so far."
                        />
                    }
                />
                <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                    Each source counts the leads that came in during the period,
                    and where they stand today.
                </p>
            </Panel>

            <div className="grid gap-6 lg:grid-cols-2">
                <Panel title="Where those leads stand">
                    <BarList
                        bars={data.pipeline.map((s) => ({
                            key: s.value,
                            label: s.label,
                            value: s.count,
                            display: s.count.toLocaleString('en-IN'),
                        }))}
                        empty="No leads came in during the period."
                    />
                </Panel>
                <Panel title="Why leads were lost">
                    <BarList
                        tone="coral"
                        bars={data.lostReasons.map((r) => ({
                            key: r.label,
                            label: r.label,
                            value: r.count,
                            display: r.count.toLocaleString('en-IN'),
                        }))}
                        empty="No leads were marked lost in the period."
                    />
                </Panel>
            </div>
        </div>
    );
}
