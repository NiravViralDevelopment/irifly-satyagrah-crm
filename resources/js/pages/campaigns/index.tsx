import { Head, Link, router } from '@inertiajs/react';
import {
    Megaphone,
    MoreHorizontal,
    Pencil,
    PlugZap,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { CampaignSheet } from '@/components/campaigns/campaign-sheet';
import { CopyButton } from '@/components/campaigns/copy-button';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Tile } from '@/components/construction/tile';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    DataTable,
    EmptyState,
    PageHeader,
    Panel,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import {
    formatDate,
    formatINR,
    formatINRShort,
    formatPhoneIN,
} from '@/lib/format';
import { edit as adLeadsEdit } from '@/routes/ad-leads';
import { destroy } from '@/routes/campaigns';
import { index as leadsIndex } from '@/routes/leads';
import type { Campaign, Option } from '@/types/crm';

type Totals = {
    spend: number;
    leads: number;
    visits: number;
    converted: number;
    bookings: number;
    bookedValue: number;
    calls: number;
    costPerLead: number | null;
    costPerBooking: number | null;
    roi: number | null;
};

type Props = {
    campaigns: Campaign[];
    totals: Totals;
    formLink: string;
    sources: Option[];
    projects: Option[];
    telephony: boolean;
    adPlatforms: Option[];
    /** Owners and admins, who can connect ad accounts in Settings. */
    canConnectAds: boolean;
};

function runs(c: Campaign): string {
    if (c.startsOn && c.endsOn) {
        return `${formatDate(c.startsOn)} to ${formatDate(c.endsOn)}`;
    }

    if (c.startsOn) {
        return `From ${formatDate(c.startsOn)}`;
    }

    return c.endsOn ? `Until ${formatDate(c.endsOn)}` : '';
}

function Num({ children }: { children: React.ReactNode }) {
    return <span className="block text-right tabular-nums">{children}</span>;
}

/** Campaigns, what each cost and what each brought in. */
export default function CampaignsIndex({
    campaigns,
    totals,
    formLink,
    sources,
    projects,
    telephony,
    adPlatforms,
    canConnectAds,
}: Props) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<Campaign | null>(null);
    const [removing, setRemoving] = useState<Campaign | null>(null);
    const [busy, setBusy] = useState(false);

    const columns: Column<Campaign>[] = [
        {
            key: 'name',
            header: 'Campaign',
            cell: (c) => (
                <span className="block min-w-0">
                    <span className="flex items-center gap-2">
                        <span className="truncate font-medium text-ink">
                            {c.name}
                        </span>
                        {!c.isActive && (
                            <StatusBadge tone="neutral">Off</StatusBadge>
                        )}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {[
                            c.source.label,
                            c.adPlatform
                                ? `leads from ${c.adPlatform.label}`
                                : null,
                            c.phoneNumber ? formatPhoneIN(c.phoneNumber) : null,
                            c.project?.name,
                            runs(c),
                        ]
                            .filter(Boolean)
                            .join(', ')}
                    </span>
                </span>
            ),
        },
        {
            key: 'spend',
            header: 'Spent',
            className: 'text-right',
            cell: (c) => (
                <Num>
                    {c.spend > 0 ? formatINRShort(c.spend) : '-'}
                    {c.spendSynced && (
                        <span className="block text-[12px] text-ink-muted">
                            synced daily
                        </span>
                    )}
                </Num>
            ),
        },
        {
            key: 'leads',
            header: 'Leads',
            className: 'text-right',
            cell: (c) =>
                c.leads > 0 ? (
                    <Link
                        href={leadsIndex({
                            query: { campaign: String(c.id) },
                        })}
                        className="block text-right text-tide-ink tabular-nums hover:underline"
                    >
                        {c.leads}
                        {c.hot > 0 && (
                            <span className="ml-1 text-[13px] text-coral-ink">
                                ({c.hot} hot)
                            </span>
                        )}
                    </Link>
                ) : (
                    <Num>0</Num>
                ),
        },
        ...(telephony
            ? [
                  {
                      key: 'calls',
                      header: 'Calls',
                      className: 'text-right',
                      cell: (c: Campaign) => (
                          <Num>
                              {c.phoneNumber || c.calls > 0 ? c.calls : '-'}
                          </Num>
                      ),
                  },
              ]
            : []),
        {
            key: 'visits',
            header: 'Visits',
            className: 'text-right',
            cell: (c) => <Num>{c.visits}</Num>,
        },
        {
            key: 'converted',
            header: 'Converted',
            className: 'text-right',
            cell: (c) => <Num>{c.converted}</Num>,
        },
        {
            key: 'booked',
            header: 'Booked',
            className: 'text-right',
            cell: (c) => (
                <Num>
                    {c.bookings > 0
                        ? `${formatINRShort(c.bookedValue)} (${c.bookings})`
                        : '-'}
                </Num>
            ),
        },
        {
            key: 'cpl',
            header: 'Per lead',
            className: 'text-right',
            cell: (c) => (
                <Num>
                    {c.costPerLead !== null ? formatINR(c.costPerLead) : '-'}
                </Num>
            ),
        },
        {
            key: 'roi',
            header: 'Return',
            className: 'text-right',
            cell: (c) => (
                <span
                    className={
                        c.roi === null
                            ? 'block text-right text-ink-muted'
                            : c.roi >= 0
                              ? 'block text-right text-ink tabular-nums'
                              : 'block text-right text-coral-ink tabular-nums'
                    }
                >
                    {c.roi === null ? '-' : `${c.roi}%`}
                </span>
            ),
        },
        {
            key: 'actions',
            header: 'Actions',
            className: 'w-px whitespace-nowrap text-right',
            cell: (c) => (
                <span className="flex items-center justify-end gap-1">
                    {c.isActive && <CopyButton text={c.link} label="Link" />}
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8 text-ink-muted"
                                aria-label={`More for ${c.name}`}
                            >
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="min-w-44">
                            <DropdownMenuItem onSelect={() => setEditing(c)}>
                                <Pencil />
                                Edit
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                className="text-coral-ink"
                                onSelect={() => setRemoving(c)}
                            >
                                <Trash2 />
                                Remove
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title="Campaigns" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Campaigns"
                    description="What each campaign cost and what it brought in: leads, site visits and bookings."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {canConnectAds && (
                                <Button variant="outline" asChild>
                                    <Link href={adLeadsEdit()}>
                                        <PlugZap />
                                        Ad leads
                                    </Link>
                                </Button>
                            )}
                            <Button onClick={() => setAdding(true)}>
                                <Plus />
                                Add a campaign
                            </Button>
                        </div>
                    }
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <Tile
                        label="Spent"
                        value={formatINRShort(totals.spend)}
                        hint={`Across ${campaigns.length} ${campaigns.length === 1 ? 'campaign' : 'campaigns'}`}
                    />
                    <Tile
                        label="Leads"
                        value={String(totals.leads)}
                        hint={
                            totals.costPerLead !== null
                                ? `${formatINR(totals.costPerLead)} a lead`
                                : 'No spend recorded yet'
                        }
                    />
                    <Tile
                        label="Booked"
                        value={formatINRShort(totals.bookedValue)}
                        hint={
                            totals.bookings === 0
                                ? 'No bookings yet'
                                : `${totals.bookings} ${totals.bookings === 1 ? 'booking' : 'bookings'}${totals.costPerBooking !== null ? `, ${formatINRShort(totals.costPerBooking)} spent on each` : ''}`
                        }
                    />
                    <Tile
                        label="Return on spend"
                        value={totals.roi === null ? '-' : `${totals.roi}%`}
                        hint="Booked value less spend, against spend"
                        tone={
                            totals.roi !== null && totals.roi < 0
                                ? 'coral'
                                : undefined
                        }
                    />
                </div>

                <Panel>
                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div className="min-w-0">
                            <p className="text-sm font-medium text-ink">
                                Your enquiry form
                            </p>
                            <p className="truncate text-[13px] text-ink-muted">
                                {formLink}
                            </p>
                            <p className="mt-0.5 text-[13px] text-ink-muted">
                                Use a campaign's link in its ads. UTM tags on
                                the link, such as utm_source, are saved on the
                                lead too.
                            </p>
                        </div>
                        <div className="flex gap-2">
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={formLink}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Open
                                </a>
                            </Button>
                            <CopyButton text={formLink} label="Copy link" />
                        </div>
                    </div>
                </Panel>

                <Panel>
                    {campaigns.length === 0 ? (
                        <EmptyState
                            icon={Megaphone}
                            title="No campaigns yet"
                            description="Add your ads, hoardings and portal listings as campaigns to see which ones bring leads and bookings for the money."
                            action={
                                <Button onClick={() => setAdding(true)}>
                                    <Plus />
                                    Add a campaign
                                </Button>
                            }
                        />
                    ) : (
                        <DataTable
                            columns={columns}
                            rows={campaigns}
                            rowKey={(c) => String(c.id)}
                            rowLabel={(c) => c.name}
                        />
                    )}
                </Panel>
            </div>

            <CampaignSheet
                open={adding || editing !== null}
                onClose={() => {
                    setAdding(false);
                    setEditing(null);
                }}
                campaign={editing}
                sources={sources}
                projects={projects}
                adPlatforms={adPlatforms}
                telephony={telephony}
            />

            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
                title={`Remove ${removing?.name ?? 'campaign'}?`}
                description={
                    removing && removing.leads > 0
                        ? 'It has leads, so it stays. Switch it off instead to keep its numbers in the reports.'
                        : 'It has no leads, so nothing else changes.'
                }
                confirmLabel="Remove"
                processing={busy}
                onConfirm={() => {
                    if (!removing) {
                        return;
                    }

                    router.delete(destroy(removing.id).url, {
                        preserveScroll: true,
                        onStart: () => setBusy(true),
                        onFinish: () => {
                            setBusy(false);
                            setRemoving(null);
                        },
                    });
                }}
            />
        </>
    );
}
