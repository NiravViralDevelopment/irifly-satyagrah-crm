import { Head, router } from '@inertiajs/react';
import { HardHat, MoreHorizontal, Plus, Receipt, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { ExpenseSheet } from '@/components/construction/expense-sheet';
import { LabourSheet } from '@/components/construction/labour-sheet';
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
} from '@/design-system';
import { formatDate, formatINR, formatINRShort } from '@/lib/format';
import { destroy as destroyExpense } from '@/routes/construction/expenses';
import { destroy as destroyLabour } from '@/routes/construction/labour';
import { index as logIndex } from '@/routes/construction/log';
import type {
    ConstructionOptions,
    LabourEntry,
    Option,
    Paginated,
    SiteExpense,
} from '@/types/crm';

type Filters = {
    tab?: string;
    q?: string;
    category?: string;
    party_id?: string;
    from?: string;
    to?: string;
};

type Props = {
    scope: string | null;
    tab: string;
    labour: Paginated<LabourEntry>;
    expenses: Paginated<SiteExpense>;
    totals: { labourCost: number; labourDays: number; spend: number };
    filters: Filters;
    projects: Option[];
    contractors: Option[];
    parties: Option[];
    milestones: Option[];
    options: ConstructionOptions;
    defaultProjectId: number | null;
    can: { manage: boolean };
};

/** The site log: a day's labour, and money spent (modules 92 and 99). */
export default function SiteLog({
    scope,
    tab,
    labour,
    expenses,
    totals,
    filters,
    projects,
    contractors,
    parties,
    milestones,
    options,
    defaultProjectId,
    can,
}: Props) {
    const [term, setTerm] = useState(filters.q ?? '');
    const [addingLabour, setAddingLabour] = useState(false);
    const [editingLabour, setEditingLabour] = useState<LabourEntry | null>(
        null,
    );
    const [addingExpense, setAddingExpense] = useState(false);
    const [editingExpense, setEditingExpense] = useState<SiteExpense | null>(
        null,
    );
    const [removing, setRemoving] = useState<{
        kind: 'labour' | 'expense';
        id: number;
        label: string;
    } | null>(null);
    const [busy, setBusy] = useState(false);

    const onExpenses = tab === 'expenses';

    const apply = (next: Filters) =>
        router.get(
            logIndex().url,
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useEffect(() => {
        if (!onExpenses || term === (filters.q ?? '')) {
            return;
        }

        const timer = window.setTimeout(
            () => apply({ q: term || undefined }),
            350,
        );

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term]);

    const actions = (
        label: string,
        onEdit: () => void,
        onRemove: () => void,
    ) => (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={`Actions for ${label}`}
                    onClick={(e) => e.stopPropagation()}
                >
                    <MoreHorizontal />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem onSelect={onEdit}>Edit</DropdownMenuItem>
                <DropdownMenuItem
                    className="text-coral-ink"
                    onSelect={onRemove}
                >
                    Remove
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );

    const labourColumns: Column<LabourEntry>[] = [
        {
            key: 'day',
            header: 'Day',
            cell: (l) => (
                <span className="block">
                    <span className="block text-ink">
                        {formatDate(l.workedOn)}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {l.project?.name ?? 'No project'}
                    </span>
                </span>
            ),
        },
        {
            key: 'hands',
            header: 'Hands',
            cell: (l) => (
                <span className="block">
                    <span className="block text-ink tabular-nums">
                        {l.skilled + l.unskilled}
                    </span>
                    <span className="block text-[13px] text-ink-muted tabular-nums">
                        {l.skilled} skilled, {l.unskilled} unskilled
                    </span>
                </span>
            ),
        },
        {
            key: 'who',
            header: 'Contractor',
            cell: (l) => (
                <span className="block min-w-0">
                    <span className="block truncate text-ink">
                        {l.contractor?.name ?? 'Direct labour'}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {l.milestone?.name ?? ''}
                    </span>
                </span>
            ),
        },
        {
            key: 'cost',
            header: 'Cost',
            className: 'text-right',
            cell: (l) => (
                <span className="block text-right font-medium text-ink tabular-nums">
                    {formatINR(l.amount)}
                </span>
            ),
        },
    ];

    const expenseColumns: Column<SiteExpense>[] = [
        {
            key: 'what',
            header: 'What for',
            cell: (e) => (
                <span className="block min-w-0">
                    <span className="block truncate font-medium text-ink">
                        {e.title}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {e.reference}, {formatDate(e.spentOn)}
                        {e.project ? `, ${e.project.name}` : ''}
                    </span>
                </span>
            ),
        },
        {
            key: 'category',
            header: 'Category',
            cell: (e) => (
                <span className="block min-w-0">
                    <span className="block truncate text-ink">
                        {e.category.label}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {e.party?.name ?? ''}
                    </span>
                </span>
            ),
        },
        {
            key: 'bill',
            header: 'Bill',
            cell: (e) => (
                <span className="block text-[13px] text-ink-muted">
                    {e.billNumber ?? '—'}
                    {e.paidMode && (
                        <span className="block">{e.paidMode.label}</span>
                    )}
                </span>
            ),
        },
        {
            key: 'amount',
            header: 'Amount',
            className: 'text-right',
            cell: (e) => (
                <span className="block text-right font-medium text-ink tabular-nums">
                    {formatINR(e.amount)}
                </span>
            ),
        },
    ];

    if (can.manage) {
        labourColumns.push({
            key: 'actions',
            header: 'Actions',
            className: 'w-px whitespace-nowrap text-right',
            cell: (l) =>
                actions(
                    `labour on ${l.workedOn}`,
                    () => setEditingLabour(l),
                    () =>
                        setRemoving({
                            kind: 'labour',
                            id: l.id,
                            label: `the labour recorded for ${formatDate(l.workedOn)}`,
                        }),
                ),
        });

        expenseColumns.push({
            key: 'actions',
            header: 'Actions',
            className: 'w-px whitespace-nowrap text-right',
            cell: (e) =>
                actions(
                    e.reference,
                    () => setEditingExpense(e),
                    () =>
                        setRemoving({
                            kind: 'expense',
                            id: e.id,
                            label: `${e.reference}, ${e.title}`,
                        }),
                ),
        });
    }

    return (
        <>
            <Head title="Site log" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Site log"
                    description={`${scope ?? 'All projects'}: ${formatINRShort(totals.labourCost)} on labour over ${totals.labourDays.toLocaleString('en-IN')} head-days, and ${formatINRShort(totals.spend)} in site expenses.`}
                    actions={
                        can.manage ? (
                            <Button
                                onClick={() =>
                                    onExpenses
                                        ? setAddingExpense(true)
                                        : setAddingLabour(true)
                                }
                            >
                                <Plus />
                                {onExpenses
                                    ? 'Record an expense'
                                    : 'Record labour'}
                            </Button>
                        ) : null
                    }
                />

                <Panel>
                    <TabBar
                        label="Site log"
                        tabs={[
                            {
                                value: 'labour',
                                label: 'Labour',
                                count: labour.meta.total,
                            },
                            {
                                value: 'expenses',
                                label: 'Expenses',
                                count: expenses.meta.total,
                            },
                        ]}
                        value={tab}
                        onChange={(next) => apply({ tab: next })}
                    />

                    <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                        {onExpenses && (
                            <>
                                <div className="relative min-w-56 flex-1">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
                                    <Input
                                        value={term}
                                        onChange={(e) =>
                                            setTerm(e.target.value)
                                        }
                                        placeholder="What for, bill number or reference"
                                        aria-label="Search expenses"
                                        className="pl-9"
                                    />
                                </div>
                                <SelectInput
                                    aria-label="Category"
                                    options={options.categories}
                                    placeholder="Any category"
                                    value={filters.category ?? ''}
                                    onChange={(e) =>
                                        apply({
                                            category:
                                                e.target.value || undefined,
                                        })
                                    }
                                    className="w-auto min-w-40"
                                />
                                <SelectInput
                                    aria-label="Paid to"
                                    options={parties}
                                    placeholder="Anyone"
                                    value={filters.party_id ?? ''}
                                    onChange={(e) =>
                                        apply({
                                            party_id:
                                                e.target.value || undefined,
                                        })
                                    }
                                    className="w-auto min-w-40"
                                />
                            </>
                        )}

                        <label className="flex items-center gap-1.5 text-[13px] text-ink-muted">
                            From
                            <Input
                                type="date"
                                value={filters.from ?? ''}
                                onChange={(e) =>
                                    apply({ from: e.target.value || undefined })
                                }
                                className="w-auto"
                            />
                        </label>
                        <label className="flex items-center gap-1.5 text-[13px] text-ink-muted">
                            to
                            <Input
                                type="date"
                                value={filters.to ?? ''}
                                onChange={(e) =>
                                    apply({ to: e.target.value || undefined })
                                }
                                className="w-auto"
                            />
                        </label>
                    </div>

                    {onExpenses ? (
                        <>
                            <DataTable
                                columns={expenseColumns}
                                rows={expenses.data}
                                rowKey={(e) => String(e.id)}
                                empty={
                                    <EmptyState
                                        icon={Receipt}
                                        title="No expenses here"
                                        description="Record what a site spends on equipment hire, transport, permits and the rest, with the bill number."
                                        action={
                                            can.manage ? (
                                                <Button
                                                    onClick={() =>
                                                        setAddingExpense(true)
                                                    }
                                                >
                                                    <Plus />
                                                    Record an expense
                                                </Button>
                                            ) : null
                                        }
                                    />
                                }
                            />
                            <Pagination page={expenses} noun="expenses" />
                        </>
                    ) : (
                        <>
                            <DataTable
                                columns={labourColumns}
                                rows={labour.data}
                                rowKey={(l) => String(l.id)}
                                empty={
                                    <EmptyState
                                        icon={HardHat}
                                        title="No labour recorded"
                                        description="Record each day's hands and their rates, and the day's cost is worked out for you."
                                        action={
                                            can.manage ? (
                                                <Button
                                                    onClick={() =>
                                                        setAddingLabour(true)
                                                    }
                                                >
                                                    <Plus />
                                                    Record labour
                                                </Button>
                                            ) : null
                                        }
                                    />
                                }
                            />
                            <Pagination page={labour} noun="days" />
                        </>
                    )}
                </Panel>
            </div>

            {can.manage && (
                <>
                    <LabourSheet
                        open={addingLabour}
                        onClose={() => setAddingLabour(false)}
                        projects={projects}
                        contractors={contractors}
                        milestones={milestones}
                        defaultProjectId={defaultProjectId}
                    />
                    <LabourSheet
                        open={editingLabour !== null}
                        onClose={() => setEditingLabour(null)}
                        entry={editingLabour}
                        projects={projects}
                        contractors={contractors}
                        milestones={milestones}
                        defaultProjectId={defaultProjectId}
                    />
                    <ExpenseSheet
                        open={addingExpense}
                        onClose={() => setAddingExpense(false)}
                        projects={projects}
                        parties={parties}
                        milestones={milestones}
                        options={options}
                        defaultProjectId={defaultProjectId}
                    />
                    <ExpenseSheet
                        open={editingExpense !== null}
                        onClose={() => setEditingExpense(null)}
                        expense={editingExpense}
                        projects={projects}
                        parties={parties}
                        milestones={milestones}
                        options={options}
                        defaultProjectId={defaultProjectId}
                    />

                    <ConfirmDialog
                        open={removing !== null}
                        onOpenChange={(o) => !o && setRemoving(null)}
                        title="Remove this entry?"
                        description={
                            removing
                                ? `${removing.label} will be removed from the site log.`
                                : ''
                        }
                        confirmLabel="Remove"
                        processing={busy}
                        onConfirm={() => {
                            if (!removing) {
                                return;
                            }

                            setBusy(true);
                            const url =
                                removing.kind === 'labour'
                                    ? destroyLabour(removing.id).url
                                    : destroyExpense(removing.id).url;

                            router.delete(url, {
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
