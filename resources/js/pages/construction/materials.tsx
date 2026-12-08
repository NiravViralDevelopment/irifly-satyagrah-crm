import { Head, Link, router } from '@inertiajs/react';
import { Boxes, MoreHorizontal, Plus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { MaterialSheet } from '@/components/construction/material-sheet';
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
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import { withUnit } from '@/lib/construction';
import { formatINR, formatINRShort } from '@/lib/format';
import {
    destroy,
    index as materialsIndex,
} from '@/routes/construction/materials';
import { show as stockShow } from '@/routes/construction/stock';
import type { Material, MaterialOptions } from '@/types/crm';

type Filters = { q?: string; category?: string; active?: string; low?: string };

type Props = {
    scope: string | null;
    materials: Material[];
    summary: { materials: number; stockValue: number; low: number };
    filters: Filters;
    options: MaterialOptions;
    can: { manage: boolean };
};

/** The materials catalogue and what each one stands at (modules 93 and 94). */
export default function Materials({
    scope,
    materials,
    summary,
    filters,
    options,
    can,
}: Props) {
    const [term, setTerm] = useState(filters.q ?? '');
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<Material | null>(null);
    const [removing, setRemoving] = useState<Material | null>(null);
    const [busy, setBusy] = useState(false);

    const apply = (next: Filters) =>
        router.get(
            materialsIndex().url,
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

    const columns: Column<Material>[] = [
        {
            key: 'name',
            header: 'Material',
            cell: (m) => (
                <Link
                    href={stockShow(m.id).url}
                    className="block min-w-0"
                    onClick={(e) => e.stopPropagation()}
                >
                    <span className="block truncate font-medium text-ink">
                        {m.name}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {m.category.label}
                        {m.code ? ` · ${m.code}` : ''}
                    </span>
                </Link>
            ),
        },
        {
            key: 'inHand',
            header: 'On site',
            className: 'text-right',
            cell: (m) => (
                <span className="block text-right">
                    <span className="block text-ink tabular-nums">
                        {withUnit(m.inHand, m.unit.short)}
                    </span>
                    {m.reorderLevel > 0 && (
                        <span className="block text-[13px] text-ink-muted tabular-nums">
                            reorder at {withUnit(m.reorderLevel, m.unit.short)}
                        </span>
                    )}
                </span>
            ),
        },
        {
            key: 'value',
            header: 'Worth',
            className: 'text-right',
            cell: (m) => (
                <span className="block text-right text-ink tabular-nums">
                    {m.value > 0 ? formatINR(m.value) : '—'}
                </span>
            ),
        },
        {
            key: 'rate',
            header: 'Usual rate',
            className: 'text-right',
            cell: (m) => (
                <span className="block text-right text-ink-muted tabular-nums">
                    {m.rate > 0 ? `${formatINR(m.rate)}/${m.unit.one}` : '—'}
                </span>
            ),
        },
        {
            key: 'state',
            header: 'State',
            cell: (m) => (
                <span className="flex items-center gap-2">
                    {m.isLow && <StatusBadge tone="amber">Low</StatusBadge>}
                    {!m.isActive && (
                        <span className="text-[13px] text-ink-muted">
                            Not in use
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
            cell: (m) => (
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Actions for ${m.name}`}
                            onClick={(e) => e.stopPropagation()}
                        >
                            <MoreHorizontal />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem onSelect={() => setEditing(m)}>
                            Edit
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            className="text-coral-ink"
                            onSelect={() => setRemoving(m)}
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
            <Head title="Materials" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Materials"
                    description={`The catalogue is shared across your projects. What is on site is counted for ${scope ?? 'every project'}.`}
                    actions={
                        can.manage ? (
                            <Button onClick={() => setAdding(true)}>
                                <Plus />
                                Add a material
                            </Button>
                        ) : null
                    }
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <Tile
                        label="Materials"
                        value={String(summary.materials)}
                        hint="In the catalogue"
                    />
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
                </div>

                <Panel>
                    <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                        <div className="relative min-w-56 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
                            <Input
                                value={term}
                                onChange={(e) => setTerm(e.target.value)}
                                placeholder="Name, code or HSN"
                                aria-label="Search materials"
                                className="pl-9"
                            />
                        </div>
                        <SelectInput
                            aria-label="Kind of material"
                            options={options.materialCategories}
                            placeholder="Every kind"
                            value={filters.category ?? ''}
                            onChange={(e) =>
                                apply({ category: e.target.value || undefined })
                            }
                            className="w-auto min-w-40"
                        />
                        <SelectInput
                            aria-label="Stock level"
                            options={[{ value: 'yes', label: 'Running low' }]}
                            placeholder="Every level"
                            value={filters.low ?? ''}
                            onChange={(e) =>
                                apply({ low: e.target.value || undefined })
                            }
                            className="w-auto min-w-36"
                        />
                        <SelectInput
                            aria-label="Still in use"
                            options={[
                                { value: 'yes', label: 'In use' },
                                { value: 'no', label: 'Not in use' },
                            ]}
                            placeholder="In use and not"
                            value={filters.active ?? ''}
                            onChange={(e) =>
                                apply({ active: e.target.value || undefined })
                            }
                            className="w-auto min-w-36"
                        />
                    </div>

                    <DataTable
                        columns={columns}
                        rows={materials}
                        rowKey={(m) => String(m.id)}
                        empty={
                            <EmptyState
                                icon={Boxes}
                                title="No materials yet"
                                description="Add the cement, steel, sand and everything else your sites buy. Once a material is here you can order it, take deliveries against it and issue it to the work."
                                action={
                                    can.manage ? (
                                        <Button onClick={() => setAdding(true)}>
                                            <Plus />
                                            Add a material
                                        </Button>
                                    ) : null
                                }
                            />
                        }
                    />
                </Panel>
            </div>

            {can.manage && (
                <>
                    <MaterialSheet
                        open={adding}
                        onClose={() => setAdding(false)}
                        options={options}
                    />
                    <MaterialSheet
                        open={editing !== null}
                        onClose={() => setEditing(null)}
                        material={editing}
                        options={options}
                    />
                    <ConfirmDialog
                        open={removing !== null}
                        onOpenChange={(o) => !o && setRemoving(null)}
                        title={`Remove ${removing?.name ?? 'this material'}?`}
                        description="Its stock history and anything already ordered stay on record. If you may buy it again, mark it not in use instead."
                        confirmLabel="Remove material"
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
