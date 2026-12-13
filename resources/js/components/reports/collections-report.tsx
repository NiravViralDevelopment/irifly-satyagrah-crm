import { Link } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { Tile } from '@/components/construction/tile';
import { type Column, DataTable, EmptyState, Panel } from '@/design-system';
import { describeChange } from '@/lib/dashboard';
import { formatDate, formatINR, formatINRShort } from '@/lib/format';
import { show as bookingShow } from '@/routes/bookings';
import type { CollectionsData, DueRow, ReportPeriod } from '@/types/reports';
import { BarList } from './bar-list';
import { DownloadButton } from './download-button';

/**
 * Money received in the period, and what is owed today, aged. Receivables
 * are as of today whatever period is chosen, and the page says so.
 */
export function CollectionsReport({
    data,
    period,
    today,
}: {
    data: CollectionsData;
    period: ReportPeriod;
    today: string;
}) {
    const { summary } = data;

    const columns: Column<DueRow>[] = [
        {
            key: 'sale',
            header: 'Sale',
            cell: (r) => (
                <Link href={bookingShow(r.id).url} className="block min-w-0">
                    <span className="block font-medium text-ink">
                        {r.customer}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {r.reference} · {r.unit}
                    </span>
                </Link>
            ),
        },
        { key: 'person', header: 'Sales person', cell: (r) => r.person },
        {
            key: 'oldest',
            header: 'Oldest due',
            cell: (r) =>
                r.oldestDueOn ? (
                    <span>
                        {formatDate(r.oldestDueOn)}
                        <span className="block text-[13px] text-coral-ink">
                            {r.days} {r.days === 1 ? 'day' : 'days'} late
                        </span>
                    </span>
                ) : (
                    '—'
                ),
        },
        {
            key: 'overdue',
            header: 'Overdue',
            align: 'right',
            cell: (r) => (
                <span className="font-medium text-coral-ink tabular-nums">
                    {formatINR(r.overdue)}
                </span>
            ),
        },
        {
            key: 'balance',
            header: 'Balance on the sale',
            align: 'right',
            cell: (r) => (
                <span className="tabular-nums">{formatINR(r.balance)}</span>
            ),
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <Tile
                    label="Received"
                    value={formatINRShort(summary.cleared)}
                    hint={
                        describeChange(
                            summary.cleared,
                            summary.previousCleared,
                            period.previousLabel,
                            'money',
                        ).text
                    }
                />
                <Tile
                    label="Awaiting clearance"
                    value={formatINRShort(summary.pending)}
                    hint={
                        summary.pendingCount === 0
                            ? 'No cheques or drafts waiting'
                            : `${summary.pendingCount} ${summary.pendingCount === 1 ? 'cheque or draft' : 'cheques and drafts'} from the period`
                    }
                    tone={summary.pending > 0 ? 'amber' : undefined}
                />
                <Tile
                    label="Owed today"
                    value={formatINRShort(summary.outstanding)}
                    hint={`On ${summary.liveSales} ${summary.liveSales === 1 ? 'sale' : 'sales'}, ${formatINRShort(summary.dueSoon)} due in 30 days`}
                />
                <Tile
                    label="Overdue today"
                    value={formatINRShort(summary.overdue)}
                    hint={
                        summary.overdue === 0
                            ? 'Nothing past its due date'
                            : `${data.overdue.length + data.moreOverdue} ${data.overdue.length + data.moreOverdue === 1 ? 'sale' : 'sales'} behind`
                    }
                    tone={summary.overdue > 0 ? 'coral' : undefined}
                />
            </div>

            {summary.bounced > 0 && (
                <p className="rounded-md border border-coral/40 bg-coral/5 px-4 py-3 text-sm text-ink">
                    {summary.bouncedCount}{' '}
                    {summary.bouncedCount === 1 ? 'payment' : 'payments'} worth{' '}
                    <span className="font-medium tabular-nums">
                        {formatINR(summary.bounced)}
                    </span>{' '}
                    bounced in the period.{' '}
                    {summary.bouncedCount === 1 ? 'It is' : 'They are'} not
                    counted as received.
                </p>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <Panel
                    title="How late the overdue money is"
                    actions={
                        <DownloadButton
                            file="dues"
                            range={period.value}
                            label="All dues CSV"
                        />
                    }
                >
                    <BarList
                        tone="coral"
                        bars={data.ageing.map((a) => ({
                            key: a.key,
                            label: a.label,
                            value: a.amount,
                            display: formatINR(a.amount),
                        }))}
                        empty="Nothing is overdue today."
                    />
                    {summary.unscheduled > 0 && (
                        <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                            {formatINR(summary.unscheduled)} is owed on sales
                            with no schedule set, so it cannot be aged. Add a
                            payment schedule to those sales to see when it is
                            due.
                        </p>
                    )}
                </Panel>
                <Panel
                    title="Received, by how it was paid"
                    actions={
                        <DownloadButton
                            file="receipts"
                            range={period.value}
                            label="Receipts CSV"
                        />
                    }
                >
                    <BarList
                        tone="shoal"
                        bars={data.modes.map((m) => ({
                            key: m.label,
                            label: m.label,
                            value: m.amount,
                            display: formatINR(m.amount),
                            detail: `${m.count} ${m.count === 1 ? 'receipt' : 'receipts'}, ${m.share}%`,
                        }))}
                        empty="Nothing was received in the period."
                    />
                </Panel>
            </div>

            <Panel title={`Overdue as of ${formatDate(today)}`}>
                <DataTable
                    columns={columns}
                    rows={data.overdue}
                    rowKey={(r) => String(r.id)}
                    empty={
                        <EmptyState
                            icon={CircleCheck}
                            title="Every instalment is paid on time"
                            description="Sales with an instalment past its due date show here, the longest overdue first."
                        />
                    }
                />
                {data.moreOverdue > 0 && (
                    <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                        {data.moreOverdue.toLocaleString('en-IN')} more in the
                        dues download.
                    </p>
                )}
            </Panel>
        </div>
    );
}
