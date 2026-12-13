import { HardHat } from 'lucide-react';
import { Tile } from '@/components/construction/tile';
import { type Column, DataTable, EmptyState, Panel } from '@/design-system';
import { formatINR, formatINRShort } from '@/lib/format';
import type { ConstructionData, ReportPeriod } from '@/types/reports';
import { BarList } from './bar-list';
import { DownloadButton } from './download-button';

type Row = ConstructionData['projects'][number];

/** What the work cost in the period, by project and by kind of spend. */
export function ConstructionReport({
    data,
    period,
}: {
    data: ConstructionData;
    period: ReportPeriod;
}) {
    const { totals } = data;
    const money = (v: number) => (
        <span className="tabular-nums">{v > 0 ? formatINR(v) : '—'}</span>
    );

    const columns: Column<Row>[] = [
        {
            key: 'name',
            header: 'Project',
            cell: (r) => (
                <span className="block">
                    <span className="block font-medium text-ink">{r.name}</span>
                    <span className="block text-[13px] text-ink-muted">
                        {r.progress === null
                            ? 'No stages yet'
                            : `${r.progress}% built`}
                    </span>
                </span>
            ),
        },
        {
            key: 'labour',
            header: 'Labour',
            align: 'right',
            cell: (r) => money(r.labour),
        },
        {
            key: 'expenses',
            header: 'Site expenses',
            align: 'right',
            cell: (r) => money(r.expenses),
        },
        {
            key: 'materials',
            header: 'Material used',
            align: 'right',
            cell: (r) => money(r.materials),
        },
        {
            key: 'cost',
            header: 'Cost of work',
            align: 'right',
            cell: (r) => <span className="font-semibold">{money(r.cost)}</span>,
        },
        {
            key: 'ordered',
            header: 'Orders placed',
            align: 'right',
            cell: (r) => money(r.ordered),
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <Tile
                    label="Cost of work"
                    value={formatINRShort(totals.cost)}
                    hint="Labour, site expenses and material used"
                />
                <Tile
                    label="Labour"
                    value={formatINRShort(totals.labour)}
                    hint="Day labour on site"
                />
                <Tile
                    label="Material used"
                    value={formatINRShort(totals.materials)}
                    hint="Issued from stock to the work"
                />
                <Tile
                    label="Orders placed"
                    value={formatINRShort(totals.ordered)}
                    hint="Committed with vendors, not yet cost"
                />
            </div>

            <Panel
                title="By project"
                actions={
                    <DownloadButton file="construction" range={period.value} />
                }
            >
                <DataTable
                    columns={columns}
                    rows={data.projects}
                    rowKey={(r) => r.name}
                    empty={
                        <EmptyState
                            icon={HardHat}
                            title="Nothing recorded on site in this period"
                            description="Labour, site expenses and material issued in the period show here by project."
                        />
                    }
                />
                <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                    Material counts when it is issued to the work, at its
                    average cost. Material bought but still in the store is
                    stock, not cost.
                </p>
            </Panel>

            <Panel title="Site expenses by kind">
                <BarList
                    tone="amber"
                    bars={data.categories.map((c) => ({
                        key: c.label,
                        label: c.label,
                        value: c.amount,
                        display: formatINR(c.amount),
                        detail: `${c.count} ${c.count === 1 ? 'entry' : 'entries'}, ${c.share}%`,
                    }))}
                    empty="No site expenses in the period."
                />
            </Panel>
        </div>
    );
}
