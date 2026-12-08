import { Head, router } from '@inertiajs/react';
import { MoreHorizontal, Plus, Search, Truck } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { PartySheet } from '@/components/construction/party-sheet';
import { TabBar } from '@/components/platform/tab-bar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    type Column,
    DataTable,
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import { destroy, index as partiesIndex } from '@/routes/construction/parties';
import type {
    ConstructionOptions,
    ConstructionParty,
    Paginated,
} from '@/types/crm';

type Props = {
    parties: Paginated<ConstructionParty>;
    counts: Record<string, number | undefined>;
    filters: { q?: string; kind?: string; active?: string };
    options: ConstructionOptions;
    can: { manage: boolean };
};

/** Contractors and vendors (modules 91 and 97). */
export default function Parties({
    parties,
    counts,
    filters,
    options,
    can,
}: Props) {
    const [term, setTerm] = useState(filters.q ?? '');
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<ConstructionParty | null>(null);
    const [removing, setRemoving] = useState<ConstructionParty | null>(null);
    const [busy, setBusy] = useState(false);

    const apply = (next: Props['filters']) =>
        router.get(
            partiesIndex().url,
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useEffect(() => {
        if (term === (filters.q ?? '')) {
            return;
        }

        const timer = window.setTimeout(
            () => apply({ q: term || undefined }),
            350,
        );

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term]);

    const columns: Column<ConstructionParty>[] = [
        {
            key: 'name',
            header: 'Name',
            cell: (p) => (
                <span className="block min-w-0">
                    <span className="block truncate font-medium text-ink">
                        {p.name}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {p.trade ?? p.kind.label}
                        {p.city ? `, ${p.city}` : ''}
                    </span>
                </span>
            ),
        },
        {
            key: 'contact',
            header: 'Contact',
            cell: (p) => (
                <span className="block min-w-0">
                    <span className="block truncate text-ink">
                        {p.contactPerson ?? '—'}
                    </span>
                    <span className="block text-[13px] text-ink-muted tabular-nums">
                        {p.mobile ?? ''}
                    </span>
                </span>
            ),
        },
        {
            key: 'gstin',
            header: 'GSTIN',
            cell: (p) => (
                <span className="block text-[13px] text-ink-muted tabular-nums">
                    {p.gstin ?? '—'}
                </span>
            ),
        },
        {
            key: 'kind',
            header: 'Type',
            cell: (p) => (
                <span className="flex items-center gap-2">
                    <StatusBadge
                        tone={p.kind.value === 'contractor' ? 'tide' : 'shoal'}
                    >
                        {p.kind.label}
                    </StatusBadge>
                    {!p.isActive && (
                        <span className="text-[13px] text-ink-muted">
                            Not active
                        </span>
                    )}
                </span>
            ),
        },
    ];

    if (can.manage) {
        columns.push({
            key: 'actions',
            header: 'Actions',
            className: 'w-px whitespace-nowrap text-right',
            cell: (p) => (
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Actions for ${p.name}`}
                            onClick={(e) => e.stopPropagation()}
                        >
                            <MoreHorizontal />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem onSelect={() => setEditing(p)}>
                            Edit
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            className="text-coral-ink"
                            onSelect={() => setRemoving(p)}
                        >
                            Remove
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            ),
        });
    }

    return (
        <>
            <Head title="Contractors and vendors" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Contractors and vendors"
                    description="The firms your sites work with: who does the work, and who supplies the material."
                    actions={
                        can.manage ? (
                            <Button onClick={() => setAdding(true)}>
                                <Plus />
                                Add a firm
                            </Button>
                        ) : null
                    }
                />

                <Panel>
                    <TabBar
                        label="Type of firm"
                        tabs={[
                            {
                                value: '',
                                label: 'All',
                                count: parties.meta.total,
                            },
                            {
                                value: 'contractor',
                                label: 'Contractors',
                                count: counts.contractor ?? 0,
                            },
                            {
                                value: 'vendor',
                                label: 'Vendors',
                                count: counts.vendor ?? 0,
                            },
                        ]}
                        value={filters.kind ?? ''}
                        onChange={(kind) => apply({ kind: kind || undefined })}
                    />

                    <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                        <div className="relative min-w-56 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
                            <Input
                                value={term}
                                onChange={(e) => setTerm(e.target.value)}
                                placeholder="Name, trade, contact or city"
                                aria-label="Search contractors and vendors"
                                className="pl-9"
                            />
                        </div>
                        <SelectInput
                            aria-label="Still working with them"
                            options={[
                                { value: 'yes', label: 'Active only' },
                                { value: 'no', label: 'Not active' },
                            ]}
                            placeholder="Active and not"
                            value={filters.active ?? ''}
                            onChange={(e) =>
                                apply({ active: e.target.value || undefined })
                            }
                            className="w-auto min-w-40"
                        />
                    </div>

                    <DataTable
                        columns={columns}
                        rows={parties.data}
                        rowKey={(p) => String(p.id)}
                        empty={
                            <EmptyState
                                icon={Truck}
                                title="No firms yet"
                                description="Add the contractors who work on your sites and the vendors who supply them, so labour and expenses can be recorded against the right firm."
                                action={
                                    can.manage ? (
                                        <Button onClick={() => setAdding(true)}>
                                            <Plus />
                                            Add a firm
                                        </Button>
                                    ) : null
                                }
                            />
                        }
                    />
                    <Pagination page={parties} noun="firms" />
                </Panel>
            </div>

            {can.manage && (
                <>
                    <PartySheet
                        open={adding}
                        onClose={() => setAdding(false)}
                        options={options}
                    />
                    <PartySheet
                        open={editing !== null}
                        onClose={() => setEditing(null)}
                        party={editing}
                        options={options}
                    />
                    <ConfirmDialog
                        open={removing !== null}
                        onOpenChange={(o) => !o && setRemoving(null)}
                        title={`Remove ${removing?.name ?? 'this firm'}?`}
                        description="Labour and expenses already recorded against them stay on record. If you may work with them again, mark them not active instead."
                        confirmLabel="Remove firm"
                        processing={busy}
                        onConfirm={() => {
                            if (!removing) {
                                return;
                            }

                            setBusy(true);
                            router.delete(destroy(removing.id).url, {
                                preserveScroll: true,
                                onFinish: () => {
                                    setBusy(false);
                                    setRemoving(null);
                                },
                            });
                        }}
                    />
                </>
            )}
        </>
    );
}
