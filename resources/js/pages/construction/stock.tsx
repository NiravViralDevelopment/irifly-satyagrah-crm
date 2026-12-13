import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDownToLine,
    ArrowUpFromLine,
    MoreHorizontal,
    PackageSearch,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { MovementSheet } from '@/components/construction/movement-sheet';
import { Tile } from '@/components/construction/tile';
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
import { withUnit } from '@/lib/construction';
import { formatDate, formatINR, formatINRShort } from '@/lib/format';
import {
    destroy,
    index as stockIndex,
    show,
} from '@/routes/construction/stock';
import type {
    Material,
    MaterialChoice,
    MaterialOptions,
    Option,
    Paginated,
    StockMovement,
} from '@/types/crm';

type Filters = {
    q?: string;
    kind?: string;
    material_id?: string;
    from?: string;
    to?: string;
};

type Props = {
    scope: string | null;
    movements: Paginated<StockMovement>;
    inHand: Material[];
    summary: {
        stockValue: number;
        low: number;
        issuedThisMonth: number;
        receivedThisMonth: number;
    };
    filters: Filters;
    projects: Option[];
    materials: MaterialChoice[];
    milestones: Option[];
    parties: Option[];
    options: MaterialOptions;
    defaultProjectId: number | null;
    today: string;
    can: { manage: boolean };
};

/** Stock on site, and everything that moved it (modules 94 and 98). */
export default function Stock({
    scope,
    movements,
    inHand,
    summary,
    filters,
    projects,
    materials,
    milestones,
    parties,
    options,
    defaultProjectId,
    today,
    can,
}: Props) {
    const [recording, setRecording] = useState<string | null>(null);
    const [removing, setRemoving] = useState<StockMovement | null>(null);
    const [busy, setBusy] = useState(false);

    const apply = (next: Filters) =>
        router.get(
            stockIndex().url,
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const columns: Column<StockMovement>[] = [
        {
            key: 'material',
            header: 'Material',
            cell: (m) => (
                <Link
                    href={show(m.materialId).url}
                    className="block min-w-0"
                    onClick={(e) => e.stopPropagation()}
                >
                    <span className="block truncate font-medium text-ink">
                        {m.material}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {formatDate(m.happenedOn)}
                        {m.project ? ` · ${m.project.name}` : ''}
                    </span>
                </Link>
            ),
        },
        {
            key: 'kind',
            header: 'Movement',
            cell: (m) => (
                <span className="block min-w-0">
                    <StatusBadge tone={m.kind.tone}>{m.kind.label}</StatusBadge>
                    <span className="mt-0.5 block truncate text-[13px] text-ink-muted">
                        {m.order
                            ? `Order ${m.order.reference}`
                            : (m.issuedTo ??
                              m.milestone?.name ??
                              m.party?.name ??
                              (m.challan ? `Challan ${m.challan}` : ''))}
                    </span>
                </span>
            ),
        },
        {
            key: 'quantity',
            header: 'Quantity',
            className: 'text-right',
            cell: (m) => (
                <span className="block text-right text-ink tabular-nums">
                    {m.quantity > 0 ? '+' : ''}
                    {withUnit(m.quantity, m.unit)}
                </span>
            ),
        },
        {
            key: 'amount',
            header: 'Value',
            className: 'text-right',
            cell: (m) => (
                <span className="block text-right text-ink-muted tabular-nums">
                    {formatINR(Math.abs(m.amount))}
                </span>
            ),
        },
    ];

    if (can.manage) {
        columns.push({
            key: 'actions',
            header: 'Actions',
            className: 'w-px whitespace-nowrap text-right',
            cell: (m) => (
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Actions for this ${m.kind.label.toLowerCase()} entry`}
                            onClick={(e) => e.stopPropagation()}
                        >
                            <MoreHorizontal />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            className="text-coral-ink"
                            onSelect={() => setRemoving(m)}
                        >
                            Remove entry
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            ),
        });
    }

    return (
        <>
            <Head title="Stock on site" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Stock on site"
                    description={`What is on site for ${scope ?? 'every project'}, and every delivery, issue and return behind it.`}
                    actions={
                        can.manage ? (
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    variant="outline"
                                    onClick={() => setRecording('receipt')}
                                >
                                    <ArrowDownToLine />
                                    Take in
                                </Button>
                                <Button onClick={() => setRecording('issue')}>
                                    <ArrowUpFromLine />
                                    Issue
                                </Button>
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            variant="outline"
                                            size="icon"
                                            aria-label="More stock entries"
                                        >
                                            <MoreHorizontal />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setRecording('return')
                                            }
                                        >
                                            Return to store
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setRecording('adjustment')
                                            }
                                        >
                                            Adjust after a count
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                        ) : null
                    }
                />

                <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <Tile
                        label="Stock on site"
                        value={formatINRShort(summary.stockValue)}
                        hint={scope ?? 'All projects'}
                    />
                    <Tile
                        label="Running low"
                        value={String(summary.low)}
                        hint="At or below the reorder level"
                        tone={summary.low > 0 ? 'amber' : undefined}
                    />
                    <Tile
                        label="Taken in this month"
                        value={formatINRShort(summary.receivedThisMonth)}
                        hint="Deliveries and adjustments"
                    />
                    <Tile
                        label="Issued this month"
                        value={formatINRShort(summary.issuedThisMonth)}
                        hint="Material gone to the work"
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_1.6fr]">
                    <Panel title="What is on site">
                        {inHand.length === 0 ? (
                            <p className="px-5 py-6 text-sm text-ink-muted">
                                Nothing is on site yet. Take a delivery in and
                                it shows here.
                            </p>
                        ) : (
                            <ul className="divide-y divide-line">
                                {inHand.map((m) => (
                                    <li key={m.id} className="px-5 py-3">
                                        <div className="flex items-baseline justify-between gap-3">
                                            <Link
                                                href={show(m.id).url}
                                                className="truncate text-sm font-medium text-ink hover:underline"
                                            >
                                                {m.name}
                                            </Link>
                                            <span className="shrink-0 text-sm text-ink tabular-nums">
                                                {withUnit(
                                                    m.inHand,
                                                    m.unit.short,
                                                )}
                                            </span>
                                        </div>
                                        <div className="mt-0.5 flex items-baseline justify-between gap-3">
                                            <span className="text-[13px] text-ink-muted">
                                                {m.isLow ? (
                                                    <StatusBadge tone="amber">
                                                        Running low
                                                    </StatusBadge>
                                                ) : (
                                                    m.category.label
                                                )}
                                            </span>
                                            <span className="text-[13px] text-ink-muted tabular-nums">
                                                {m.value > 0
                                                    ? formatINR(m.value)
                                                    : ''}
                                            </span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel title="Movements">
                        <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                            <SelectInput
                                aria-label="Kind of movement"
                                options={options.movementKinds}
                                placeholder="Every movement"
                                value={filters.kind ?? ''}
                                onChange={(e) =>
                                    apply({ kind: e.target.value || undefined })
                                }
                                className="w-auto min-w-40"
                            />
                            <SelectInput
                                aria-label="Material"
                                options={materials}
                                placeholder="Every material"
                                value={filters.material_id ?? ''}
                                onChange={(e) =>
                                    apply({
                                        material_id:
                                            e.target.value || undefined,
                                    })
                                }
                                className="w-auto min-w-44"
                            />
                            <span className="flex items-center gap-2 text-[13px] text-ink-muted">
                                From
                                <Input
                                    type="date"
                                    aria-label="Moved on or after"
                                    value={filters.from ?? ''}
                                    onChange={(e) =>
                                        apply({
                                            from: e.target.value || undefined,
                                        })
                                    }
                                    className="w-auto"
                                />
                                to
                                <Input
                                    type="date"
                                    aria-label="Moved on or before"
                                    value={filters.to ?? ''}
                                    onChange={(e) =>
                                        apply({
                                            to: e.target.value || undefined,
                                        })
                                    }
                                    className="w-auto"
                                />
                            </span>
                        </div>

                        <DataTable
                            columns={columns}
                            rows={movements.data}
                            rowKey={(m) => String(m.id)}
                            empty={
                                <EmptyState
                                    icon={PackageSearch}
                                    title="Nothing has moved yet"
                                    description="Every delivery taken in, every issue to the work and every return shows here, so the balance of any material is always explained."
                                />
                            }
                        />
                        <Pagination page={movements} noun="entries" />
                    </Panel>
                </div>
            </div>

            {can.manage && (
                <>
                    <MovementSheet
                        open={recording !== null}
                        onClose={() => setRecording(null)}
                        kind={recording ?? 'receipt'}
                        projects={projects}
                        materials={materials}
                        milestones={milestones}
                        parties={parties}
                        defaultProjectId={defaultProjectId}
                        today={today}
                    />
                    <ConfirmDialog
                        open={removing !== null}
                        onOpenChange={(o) => !o && setRemoving(null)}
                        title="Remove this entry?"
                        description="The stock goes back to what it was before this entry. Entries made after it keep the value they were recorded at."
                        confirmLabel="Remove entry"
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
