import { Link } from '@inertiajs/react';
import { Megaphone, UserPlus } from 'lucide-react';
import { Tile } from '@/components/construction/tile';
import { type Column, DataTable, EmptyState, Panel } from '@/design-system';
import { formatINR, formatINRShort } from '@/lib/format';
import { index as campaignsIndex } from '@/routes/campaigns';
import type { MarketingData, ReportPeriod } from '@/types/reports';
import { DownloadButton } from './download-button';

type Source = MarketingData['sources'][number];
type CampaignRow = MarketingData['campaigns'][number];

/** Hot, warm, cold and unrated, as one thin bar. */
function QualityBar({ s }: { s: Source }) {
    const parts = [
        { n: s.hot, className: 'bg-coral', label: 'hot' },
        { n: s.warm, className: 'bg-amber', label: 'warm' },
        { n: s.cold, className: 'bg-line-strong', label: 'cold' },
        { n: s.unrated, className: 'bg-surface-sunken', label: 'not rated' },
    ];

    return (
        <span
            className="flex h-2 w-28 overflow-hidden rounded-full bg-surface-sunken"
            role="img"
            aria-label={parts.map((p) => `${p.n} ${p.label}`).join(', ')}
        >
            {parts.map(
                (p) =>
                    p.n > 0 && (
                        <span
                            key={p.label}
                            className={p.className}
                            style={{ width: `${(100 * p.n) / s.leads}%` }}
                        />
                    ),
            )}
        </span>
    );
}

/** Which sources bring good leads, and what each campaign returned for its spend. */
export function MarketingReport({
    data,
    period,
}: {
    data: MarketingData;
    period: ReportPeriod;
}) {
    const { summary } = data;

    const sourceColumns: Column<Source>[] = [
        {
            key: 'source',
            header: 'Source',
            cell: (s) => (
                <span className="font-medium text-ink">{s.label}</span>
            ),
        },
        { key: 'leads', header: 'Leads', align: 'right', cell: (s) => s.leads },
        {
            key: 'quality',
            header: 'Hot, warm, cold',
            cell: (s) => (
                <span className="flex items-center gap-2">
                    <QualityBar s={s} />
                    <span className="text-[13px] text-ink-muted tabular-nums">
                        {s.hot}, {s.warm}, {s.cold}
                    </span>
                </span>
            ),
        },
        {
            key: 'hotShare',
            header: 'Hot %',
            align: 'right',
            cell: (s) => `${s.hotShare}%`,
        },
        {
            key: 'visited',
            header: 'Visited %',
            align: 'right',
            cell: (s) => `${s.visitRate}%`,
        },
        {
            key: 'conversion',
            header: 'Converted %',
            align: 'right',
            cell: (s) => `${s.conversion}%`,
        },
    ];

    const campaignColumns: Column<CampaignRow>[] = [
        {
            key: 'name',
            header: 'Campaign',
            cell: (c) => (
                <span className="block min-w-0">
                    <span className="block truncate font-medium text-ink">
                        {c.name}
                    </span>
                    <span className="block text-[13px] text-ink-muted">
                        {c.source}
                        {!c.isActive && ', switched off'}
                    </span>
                </span>
            ),
        },
        {
            key: 'spend',
            header: 'Spent',
            align: 'right',
            cell: (c) => (c.spend > 0 ? formatINRShort(c.spend) : '-'),
        },
        { key: 'leads', header: 'Leads', align: 'right', cell: (c) => c.leads },
        {
            key: 'visits',
            header: 'Visits',
            align: 'right',
            cell: (c) => c.visits,
        },
        {
            key: 'bookings',
            header: 'Bookings',
            align: 'right',
            cell: (c) =>
                c.bookings > 0
                    ? `${c.bookings}, ${formatINRShort(c.bookedValue)}`
                    : '-',
        },
        {
            key: 'cpl',
            header: 'Per lead',
            align: 'right',
            cell: (c) =>
                c.costPerLead === null ? '-' : formatINR(c.costPerLead),
        },
        {
            key: 'cpb',
            header: 'Per booking',
            align: 'right',
            cell: (c) =>
                c.costPerBooking === null
                    ? '-'
                    : formatINRShort(c.costPerBooking),
        },
        {
            key: 'roi',
            header: 'Return',
            align: 'right',
            cell: (c) =>
                c.roi === null ? (
                    '-'
                ) : (
                    <span className={c.roi < 0 ? 'text-coral-ink' : undefined}>
                        {c.roi}%
                    </span>
                ),
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <Tile
                    label="New leads"
                    value={summary.leads.toLocaleString('en-IN')}
                    hint={`${summary.rated} rated so far`}
                />
                <Tile
                    label="Hot"
                    value={`${summary.hotShare}%`}
                    hint="Of the period's leads"
                />
                <Tile
                    label="Visited a site"
                    value={`${summary.visitRate}%`}
                    hint={`${summary.conversion}% converted`}
                />
                <Tile
                    label="Campaign spend"
                    value={formatINRShort(summary.spend)}
                    hint={
                        summary.campaigns === 0
                            ? 'No campaigns in the period'
                            : `${formatINRShort(summary.bookedValue)} booked from ${summary.campaigns} ${summary.campaigns === 1 ? 'campaign' : 'campaigns'}`
                    }
                />
            </div>

            <Panel
                title="Lead quality by source"
                actions={
                    <DownloadButton file="lead-quality" range={period.value} />
                }
            >
                {data.sources.length === 0 ? (
                    <EmptyState
                        icon={UserPlus}
                        title="No leads in the period"
                        description="Leads that come in will show here by source."
                    />
                ) : (
                    <DataTable
                        columns={sourceColumns}
                        rows={data.sources}
                        rowKey={(s) => s.value}
                    />
                )}
                <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                    Leads that came in during the period, with their rating
                    today. Visited means at least one site visit done.
                </p>
            </Panel>

            <Panel
                title="Campaigns"
                actions={
                    <DownloadButton file="campaigns" range={period.value} />
                }
            >
                {data.campaigns.length === 0 ? (
                    <EmptyState
                        icon={Megaphone}
                        title="No campaigns ran in the period"
                        description="Add campaigns with what you spent to see the cost per lead and the return."
                        action={
                            <Link
                                href={campaignsIndex()}
                                className="text-sm font-medium text-tide-ink hover:underline"
                            >
                                Go to Campaigns
                            </Link>
                        }
                    />
                ) : (
                    <DataTable
                        columns={campaignColumns}
                        rows={data.campaigns}
                        rowKey={(c) => String(c.id)}
                    />
                )}
                <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                    Campaigns that ran or brought leads in the period, with
                    everything they have brought in so far against everything
                    spent on them. Return is booked value less spend, against
                    spend.
                </p>
            </Panel>
        </div>
    );
}
