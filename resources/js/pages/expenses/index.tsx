import { Head, router } from '@inertiajs/react';
import {
    Check,
    ChevronLeft,
    ChevronRight,
    Download,
    MoreHorizontal,
    Paperclip,
    Pencil,
    Plus,
    Search,
    Trash2,
    Wallet,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Tile } from '@/components/construction/tile';
import { ExpenseSheet } from '@/components/expenses/expense-sheet';
import { ReviewDialog } from '@/components/expenses/review-dialog';
import { BarList } from '@/components/reports/bar-list';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    DataTable,
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import { compareMonths, monthLabel, shiftMonth } from '@/lib/expenses';
import { formatDate, formatINR, formatINRShort } from '@/lib/format';
import {
    destroy,
    download,
    index as expensesIndex,
    receipt,
} from '@/routes/expenses';
import type { Expense, ExpenseOptions, Option, Paginated } from '@/types/crm';

type Filters = { month: string; q: string; category: string; status: string };

type Props = {
    expenses: Paginated<Expense>;
    summary: {
        approved: number;
        previous: number;
        pending: number;
        pendingCount: number;
        waitingAnyMonth: number;
        byCategory: {
            value: string;
            label: string;
            total: number;
            entries: number;
        }[];
    };
    filters: Filters;
    projects: Option[];
    defaultProjectId: number | null;
    options: ExpenseOptions;
    can: { review: boolean };
};

export default function ExpensesIndex({
    expenses,
    summary,
    filters,
    projects,
    defaultProjectId,
    options,
    can,
}: Props) {
    const [q, setQ] = useState(filters.q);
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<Expense | null>(null);
    const [reviewing, setReviewing] = useState<{
        expense: Expense;
        decision: 'approved' | 'rejected';
    } | null>(null);
    const [removing, setRemoving] = useState<Expense | null>(null);
    const [busy, setBusy] = useState(false);

    const query = (next: Partial<Filters> = {}) =>
        Object.fromEntries(
            Object.entries({ ...filters, ...next }).filter(([, v]) => v),
        );
    const apply = (next: Partial<Filters>) =>
        router.get(expensesIndex().url, query(next), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });

    const allTime = filters.month === 'all';
    const label = monthLabel(filters.month);
    const previousLabel = allTime
        ? ''
        : monthLabel(shiftMonth(filters.month, -1)).split(' ')[0];
    const change = allTime
        ? null
        : compareMonths(summary.approved, summary.previous, previousLabel);
    const filtered = Boolean(filters.q || filters.category || filters.status);

    const columns: Column<Expense>[] = [
        {
            key: 'what',
            header: 'What for',
            cell: (e) => (
                <span className="block min-w-0">
                    <span className="block truncate font-medium text-ink">
                        {e.title}
                        {e.paidTo && (
                            <span className="font-normal text-ink-muted">
                                {' '}
                                to {e.paidTo}
                            </span>
                        )}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {e.reference}, {formatDate(e.spentOn)},{' '}
                        {e.category.label}
                        {e.project ? `, ${e.project.name}` : ''}
                    </span>
                </span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (e) => (
                <span className="block min-w-0">
                    <StatusBadge tone={e.status.tone}>
                        {e.status.label}
                    </StatusBadge>
                    <span
                        className={
                            e.status.value === 'rejected' && e.reviewNote
                                ? 'mt-0.5 block max-w-52 truncate text-[13px] text-coral-ink'
                                : 'mt-0.5 block max-w-52 truncate text-[13px] text-ink-muted'
                        }
                    >
                        {e.status.value === 'rejected' && e.reviewNote
                            ? e.reviewNote
                            : `By ${e.createdBy?.name ?? 'a teammate'}`}
                    </span>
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
        {
            key: 'actions',
            header: 'Actions',
            className: 'w-px whitespace-nowrap text-right',
            cell: (e) => {
                const pending = e.can.review && e.status.value === 'pending';

                return (
                    <span className="flex items-center justify-end gap-1">
                        {pending && (
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    setReviewing({
                                        expense: e,
                                        decision: 'approved',
                                    })
                                }
                            >
                                <Check />
                                Approve
                            </Button>
                        )}
                        {(pending || e.receipt || e.can.update) && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="size-8 text-ink-muted"
                                        aria-label={`More for ${e.reference}`}
                                    >
                                        <MoreHorizontal />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="min-w-44"
                                >
                                    {pending && (
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setReviewing({
                                                    expense: e,
                                                    decision: 'rejected',
                                                })
                                            }
                                        >
                                            <X />
                                            Reject
                                        </DropdownMenuItem>
                                    )}
                                    {e.receipt && (
                                        <DropdownMenuItem asChild>
                                            <a
                                                href={receipt(e.id).url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                <Paperclip />
                                                Open the bill
                                            </a>
                                        </DropdownMenuItem>
                                    )}
                                    {e.can.update && (
                                        <DropdownMenuItem
                                            onSelect={() => setEditing(e)}
                                        >
                                            <Pencil />
                                            Edit
                                        </DropdownMenuItem>
                                    )}
                                    {e.can.update && (
                                        <DropdownMenuItem
                                            className="text-coral-ink"
                                            onSelect={() => setRemoving(e)}
                                        >
                                            <Trash2 />
                                            Remove
                                        </DropdownMenuItem>
                                    )}
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </span>
                );
            },
        },
    ];

    return (
        <>
            <Head title="Expenses" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Expenses"
                    description="Office, marketing and sales spending. Site costs are kept in Construction."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <a
                                    href={download({ query: query() }).url}
                                    download
                                >
                                    <Download />
                                    Download CSV
                                </a>
                            </Button>
                            <Button onClick={() => setAdding(true)}>
                                <Plus />
                                Record an expense
                            </Button>
                        </>
                    }
                />

                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        variant="outline"
                        size="icon"
                        aria-label="Previous month"
                        disabled={allTime}
                        onClick={() =>
                            apply({ month: shiftMonth(filters.month, -1) })
                        }
                    >
                        <ChevronLeft />
                    </Button>
                    <Input
                        type="month"
                        aria-label="Month"
                        className="w-44"
                        value={allTime ? '' : filters.month}
                        onChange={(e) =>
                            e.target.value && apply({ month: e.target.value })
                        }
                    />
                    <Button
                        variant="outline"
                        size="icon"
                        aria-label="Next month"
                        disabled={allTime}
                        onClick={() =>
                            apply({ month: shiftMonth(filters.month, 1) })
                        }
                    >
                        <ChevronRight />
                    </Button>
                    <Button
                        variant={allTime ? 'default' : 'ghost'}
                        onClick={() =>
                            apply({
                                month: allTime
                                    ? new Date().toISOString().slice(0, 7)
                                    : 'all',
                            })
                        }
                    >
                        {allTime ? 'Back to this month' : 'All time'}
                    </Button>
                </div>

                <div className="grid grid-cols-3 gap-2 sm:gap-3">
                    <Tile
                        label={`Spent, ${label}`}
                        value={formatINRShort(summary.approved)}
                        hint={change ?? 'Approved expenses only'}
                    />
                    <Tile
                        label="Waiting for approval"
                        value={formatINRShort(summary.pending)}
                        hint={
                            summary.pendingCount === 0
                                ? 'Nothing waiting'
                                : summary.pendingCount === 1
                                  ? '1 claim'
                                  : `${summary.pendingCount} claims`
                        }
                        tone={summary.pendingCount > 0 ? 'amber' : undefined}
                    />
                    <Tile
                        label="Biggest category"
                        value={summary.byCategory[0]?.label ?? 'None yet'}
                        hint={
                            summary.byCategory[0]
                                ? `${formatINRShort(summary.byCategory[0].total)} across ${summary.byCategory[0].entries} ${summary.byCategory[0].entries === 1 ? 'entry' : 'entries'}`
                                : `Nothing approved in ${label}`
                        }
                    />
                </div>

                {can.review &&
                    summary.waitingAnyMonth > summary.pendingCount && (
                        <p className="rounded-md bg-amber-soft px-4 py-2.5 text-sm text-amber-ink">
                            {summary.waitingAnyMonth} claims are waiting for
                            approval in all.{' '}
                            <button
                                type="button"
                                className="font-medium underline"
                                onClick={() =>
                                    apply({ month: 'all', status: 'pending' })
                                }
                            >
                                Show them
                            </button>
                        </p>
                    )}

                <div className="grid items-start gap-6 2xl:grid-cols-[1fr_18rem]">
                    <Panel>
                        <div className="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                            <form
                                className="relative min-w-48 flex-1"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    apply({ q });
                                }}
                            >
                                <Search
                                    className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-ink-muted"
                                    aria-hidden="true"
                                />
                                <Input
                                    type="search"
                                    value={q}
                                    onChange={(e) => setQ(e.target.value)}
                                    placeholder="Search by what, who or bill number"
                                    aria-label="Search expenses"
                                    className="pl-8"
                                />
                            </form>
                            <SelectInput
                                aria-label="Category"
                                wrapperClassName="w-52"
                                value={filters.category}
                                onChange={(e) =>
                                    apply({ category: e.target.value })
                                }
                                placeholder="Every category"
                                options={options.categories}
                            />
                            <SelectInput
                                aria-label="Status"
                                wrapperClassName="w-48"
                                value={filters.status}
                                onChange={(e) =>
                                    apply({ status: e.target.value })
                                }
                                placeholder="Any status"
                                options={options.statuses}
                            />
                            {filtered && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setQ('');
                                        apply({
                                            q: '',
                                            category: '',
                                            status: '',
                                        });
                                    }}
                                >
                                    Clear
                                </Button>
                            )}
                        </div>
                        <DataTable
                            columns={columns}
                            rows={expenses.data}
                            rowKey={(e) => String(e.id)}
                            rowLabel={(e) => `${e.reference}, ${e.title}`}
                            onOpen={(e) => e.can.update && setEditing(e)}
                            empty={
                                <EmptyState
                                    icon={Wallet}
                                    title={
                                        filtered
                                            ? 'No expenses match'
                                            : `No expenses in ${label}`
                                    }
                                    description={
                                        filtered
                                            ? 'Try another search or clear the filters.'
                                            : 'Record office, marketing and travel spending here, with the bill.'
                                    }
                                    action={
                                        !filtered && (
                                            <Button
                                                variant="outline"
                                                onClick={() => setAdding(true)}
                                            >
                                                <Plus />
                                                Record an expense
                                            </Button>
                                        )
                                    }
                                />
                            }
                        />
                        <Pagination page={expenses} noun="expenses" />
                    </Panel>

                    <Panel title="By category">
                        <BarList
                            bars={summary.byCategory.map((c) => ({
                                key: c.value,
                                label: c.label,
                                value: c.total,
                                display: formatINRShort(c.total),
                                detail:
                                    c.entries === 1
                                        ? '1 entry'
                                        : `${c.entries} entries`,
                            }))}
                            empty={`Nothing approved in ${label}.`}
                        />
                    </Panel>
                </div>
            </div>

            <ExpenseSheet
                key={editing ? `edit-${editing.id}` : adding ? 'new' : 'closed'}
                open={adding || editing !== null}
                onClose={() => {
                    setAdding(false);
                    setEditing(null);
                }}
                expense={editing}
                projects={projects}
                options={options}
                defaultProjectId={defaultProjectId}
                needsApproval={!can.review}
            />
            {reviewing && (
                <ReviewDialog
                    expense={reviewing.expense}
                    decision={reviewing.decision}
                    onOpenChange={(open) => !open && setReviewing(null)}
                />
            )}
            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
                title="Remove this expense?"
                description={`${removing?.reference ?? ''}, ${removing?.title ?? ''}, is removed from the totals.`}
                confirmLabel="Remove expense"
                processing={busy}
                onConfirm={() => {
                    if (!removing) {
                        return;
                    }

                    setBusy(true);
                    router.delete(destroy(removing.id).url, {
                        preserveScroll: true,
                        onSuccess: () => setRemoving(null),
                        onFinish: () => setBusy(false),
                    });
                }}
            />
        </>
    );
}
