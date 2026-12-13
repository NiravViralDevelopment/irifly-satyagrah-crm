import { Link } from '@inertiajs/react';
import { Handshake } from 'lucide-react';
import { Tile } from '@/components/construction/tile';
import { type Column, DataTable, EmptyState, Panel } from '@/design-system';
import { describeChange } from '@/lib/dashboard';
import { formatDate, formatINR, formatINRShort } from '@/lib/format';
import { show as bookingShow } from '@/routes/bookings';
import type { ReportPeriod, SaleRow, SalesData } from '@/types/reports';
import { BarList } from './bar-list';
import { DownloadButton } from './download-button';

/** Sales booked in the period, by project and by person, with the list. */
export function SalesReport({
    data,
    period,
}: {
    data: SalesData;
    period: ReportPeriod;
}) {
    const { summary } = data;

    const columns: Column<SaleRow>[] = [
        {
            key: 'booking',
            header: 'Sale',
            cell: (b) => (
                <Link href={bookingShow(b.id).url} className="block min-w-0">
                    <span className="block font-medium text-ink">
                        {b.customer}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {b.reference} · {b.unit}
                    </span>
                </Link>
            ),
        },
        {
            key: 'date',
            header: 'Booked on',
            cell: (b) => formatDate(b.bookedOn),
        },
        { key: 'project', header: 'Project', cell: (b) => b.project },
        { key: 'person', header: 'Sales person', cell: (b) => b.person },
        {
            key: 'value',
            header: 'Net value',
            align: 'right',
            cell: (b) => (
                <span className="tabular-nums">{formatINR(b.netValue)}</span>
            ),
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <Tile
                    label="Sales booked"
                    value={summary.count.toLocaleString('en-IN')}
                    hint={
                        describeChange(
                            summary.count,
                            summary.previousCount,
                            period.previousLabel,
                        ).text
                    }
                />
                <Tile
                    label="Value booked"
                    value={formatINRShort(summary.value)}
                    hint={
                        describeChange(
                            summary.value,
                            summary.previousValue,
                            period.previousLabel,
                            'money',
                        ).text
                    }
                />
                <Tile
                    label="Average sale"
                    value={formatINRShort(summary.average)}
                    hint={
                        summary.discount > 0
                            ? `${formatINRShort(summary.discount)} given in discounts`
                            : 'No discounts given'
                    }
                />
                <Tile
                    label="Cancelled"
                    value={summary.cancelled.toLocaleString('en-IN')}
                    hint={
                        summary.cancelled === 0
                            ? 'None cancelled in the period'
                            : `${formatINRShort(summary.cancelledValue)} of sales, ${formatINRShort(summary.refunded)} refunded`
                    }
                    tone={summary.cancelled > 0 ? 'coral' : undefined}
                />
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <Panel title="By project">
                    <BarList
                        bars={data.byProject.map((p) => ({
                            key: p.name,
                            label: p.name,
                            value: p.value,
                            display: formatINRShort(p.value),
                            detail: `${p.count} ${p.count === 1 ? 'sale' : 'sales'}, ${p.share}% of the value`,
                        }))}
                        empty="No sales were booked in the period."
                    />
                </Panel>
                <Panel title="By sales person">
                    <BarList
                        tone="shoal"
                        bars={data.byPerson.map((p) => ({
                            key: p.name,
                            label: p.name,
                            value: p.value,
                            display: formatINRShort(p.value),
                            detail: `${p.count} ${p.count === 1 ? 'sale' : 'sales'}, ${p.share}% of the value`,
                        }))}
                        empty="No sales were booked in the period."
                    />
                </Panel>
            </div>

            <Panel
                title="Sales in the period"
                actions={<DownloadButton file="sales" range={period.value} />}
            >
                <DataTable
                    columns={columns}
                    rows={data.bookings}
                    rowKey={(b) => String(b.id)}
                    empty={
                        <EmptyState
                            icon={Handshake}
                            title="No sales booked in this period"
                            description="Sales booked in the period are listed here, oldest first, with their net value."
                        />
                    }
                />
                {data.more > 0 && (
                    <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                        {data.more.toLocaleString('en-IN')} more in the CSV
                        download.
                    </p>
                )}
            </Panel>
        </div>
    );
}
