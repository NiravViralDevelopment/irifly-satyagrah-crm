import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Contact,
    Download,
    Pencil,
    Plus,
    Search,
    Upload,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import {
    CsvImportDialog,
    ImportResultDialog,
} from '@/components/csv-import-dialog';
import { CustomerFormSheet } from '@/components/customers/customer-form-sheet';
import { Button } from '@/components/ui/button';
import {
    DataTable,
    EmptyState,
    OwnerAvatar,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
} from '@/design-system';
import type { Column } from '@/design-system';
import { describePrice, describeProperty, lowerFirst } from '@/lib/customer';
import { formatDate, formatPhoneIN } from '@/lib/format';
import { cn } from '@/lib/utils';
import {
    bulk,
    index as customersIndex,
    show as customerShow,
} from '@/routes/customers';
import { download, template, upload } from '@/routes/customers/csv';
import type {
    Agent,
    Customer,
    CustomerFilterKey,
    CustomerFilters,
    CustomerOptions,
    ImportResult,
    Paginated,
} from '@/types/crm';

type Props = {
    customers: Paginated<Customer>;
    counts: Partial<Record<string, number>>;
    filters: CustomerFilters;
    cities: string[];
    team: Agent[];
    options: CustomerOptions;
    can: { create: boolean; manage: boolean };
};

const sortOptions = [
    { value: 'latest', label: 'Newest first' },
    { value: 'oldest', label: 'Oldest first' },
    { value: 'name', label: 'Name A to Z' },
    { value: 'contacted', label: 'Recently contacted' },
];

const requirementOptions = [
    { value: 'active', label: 'Has an open requirement' },
    { value: 'none', label: 'No open requirement' },
];

const clean = (f: CustomerFilters): CustomerFilters =>
    Object.fromEntries(
        Object.entries(f).filter(([, v]) => v !== undefined && v !== ''),
    ) as CustomerFilters;

const columns: Column<Customer>[] = [
    {
        key: 'customer',
        header: 'Customer',
        className: 'min-w-48 whitespace-nowrap',
        cell: (c) => (
            <>
                <span className="font-medium text-ink">{c.name}</span>
                <span className="block text-[13px] text-ink-muted tabular-nums">
                    {formatPhoneIN(c.mobile)}
                </span>
            </>
        ),
    },
    {
        key: 'type',
        header: 'Type',
        cell: (c) => c.type.label,
    },
    {
        key: 'looking',
        header: 'Requirement',
        className: 'hidden md:table-cell',
        cell: (c) => {
            if (!c.headline) {
                return (
                    <span className="text-ink-muted">No open requirement</span>
                );
            }

            const price = describePrice(c.headline);
            const more = c.activeRequirements - 1;

            return (
                <>
                    <span className="text-ink">
                        {c.headline.intent.label
                            .replace(/^Wants to /, '')
                            .replace(/^./, (x) => x.toUpperCase())}
                        : {lowerFirst(describeProperty(c.headline))}
                        {more > 0 && (
                            <span className="text-ink-muted">
                                {' '}
                                and {more} more
                            </span>
                        )}
                    </span>
                    <span className="block text-[13px] text-ink-muted tabular-nums">
                        {[price, c.headline.locations]
                            .filter(Boolean)
                            .join(', ') || 'No budget or location yet'}
                    </span>
                </>
            );
        },
    },
    {
        key: 'city',
        header: 'City',
        className: 'hidden lg:table-cell',
        cell: (c) =>
            c.city ?? <span className="text-ink-muted">Not added</span>,
    },
    {
        key: 'contacted',
        header: 'Last contact',
        className: 'hidden sm:table-cell whitespace-nowrap',
        cell: (c) =>
            c.lastContactedAt ? (
                <span className="tabular-nums">
                    {formatDate(c.lastContactedAt)}
                </span>
            ) : (
                <span className="text-ink-muted">Never</span>
            ),
    },
    {
        key: 'agent',
        header: 'Manager',
        cell: (c) =>
            c.assignee ? (
                <OwnerAvatar
                    initials={c.assignee.initials}
                    name={c.assignee.name}
                    avatar={c.assignee.avatar}
                />
            ) : (
                <span className="text-[13px] text-ink-muted">Unassigned</span>
            ),
    },
    {
        key: 'edit',
        header: 'Actions',
        className: 'w-px whitespace-nowrap text-right',
        cell: (c) => (
            <Link
                href={`${customerShow(c.id).url}?edit=requirement`}
                onClick={(e) => e.stopPropagation()}
                aria-label={`Edit requirement of ${c.name}`}
                className="hover:bg-surface-muted inline-flex h-control-sm items-center gap-1.5 rounded-md border border-line px-2.5 text-[13px] font-medium text-ink"
            >
                <Pencil className="size-3.5" />
                Edit
            </Link>
        ),
    },
];

export default function CustomersIndex({
    customers,
    counts,
    filters,
    cities,
    team,
    options,
    can,
}: Props) {
    const { projectScope } = usePage().props;
    const [query, setQuery] = useState(filters.q ?? '');
    const [selected, setSelected] = useState<Set<string>>(new Set());
    const [formOpen, setFormOpen] = useState(false);
    const [importOpen, setImportOpen] = useState(false);
    const [importResult, setImportResult] = useState<ImportResult | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [busy, setBusy] = useState(false);
    const firstRender = useRef(true);

    const apply = (next: CustomerFilters) => {
        setSelected(new Set());
        router.get(customersIndex().url, clean({ ...filters, ...next }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    // Search as you type, 300 ms after the last keystroke.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const t = setTimeout(() => {
            if (query !== (filters.q ?? '')) {
                apply({ q: query });
            }
        }, 300);

        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [query]);

    // "New customer" from the top bar opens the form here.
    useEffect(() => {
        if (
            can.create &&
            new URLSearchParams(window.location.search).has('new')
        ) {
            setFormOpen(true);
        }
    }, [can.create]);

    // Show skipped rows after an import.
    useEffect(
        () =>
            router.on('flash', (event) => {
                const result = (event as CustomEvent).detail?.flash?.import as
                    | ImportResult
                    | undefined;

                if (result) {
                    setImportResult(result);
                }
            }),
        [],
    );

    const total = Object.values(counts).reduce<number>(
        (a, b) => a + (b ?? 0),
        0,
    );
    const hasFilters =
        Object.keys(clean({ ...filters, type: undefined, sort: undefined }))
            .length > 0;
    const teamOptions = useMemo(
        () => [
            { value: 'unassigned', label: 'Unassigned' },
            ...team.map((a) => ({ value: String(a.id), label: a.name })),
        ],
        [team],
    );
    const cityOptions = useMemo(
        () => cities.map((c) => ({ value: c, label: c })),
        [cities],
    );
    const exportUrl = `${download().url}?${new URLSearchParams(clean(filters) as Record<string, string>).toString()}`;

    const runBulk = (data: Record<string, unknown>) => {
        setBusy(true);
        router.post(
            bulk().url,
            { ids: [...selected].map(Number), ...data },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelected(new Set());
                    setConfirmDelete(false);
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    const filterSelect = (
        key: CustomerFilterKey,
        label: string,
        opts: { value: string; label: string }[],
    ) => (
        <SelectInput
            aria-label={label}
            options={opts}
            placeholder={label}
            value={filters[key] ?? ''}
            onChange={(e) => apply({ [key]: e.target.value })}
            className={cn(
                'h-control-sm w-auto min-w-36 text-[13px]',
                filters[key] && 'border-tide bg-tide-soft text-tide-ink',
            )}
        />
    );

    return (
        <>
            <Head title="Customers" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Customers"
                    count={total}
                    actions={
                        <>
                            {can.manage && (
                                <>
                                    <Button
                                        variant="outline"
                                        onClick={() => setImportOpen(true)}
                                    >
                                        <Upload />
                                        Import
                                    </Button>
                                    <Button variant="outline" asChild>
                                        <a href={exportUrl}>
                                            <Download />
                                            Export
                                        </a>
                                    </Button>
                                </>
                            )}
                            {can.create && (
                                <Button onClick={() => setFormOpen(true)}>
                                    <Plus />
                                    Add customer
                                </Button>
                            )}
                        </>
                    }
                />

                <Panel>
                    <div
                        className="flex gap-1 overflow-x-auto border-b border-line px-3 pt-2"
                        role="tablist"
                        aria-label="Filter by customer type"
                    >
                        {[
                            { value: '', label: 'All', count: total },
                            ...options.types.map((t) => ({
                                value: t.value,
                                label: `${t.label}s`,
                                count: counts[t.value] ?? 0,
                            })),
                        ].map((tab) => {
                            const active = (filters.type ?? '') === tab.value;

                            return (
                                <button
                                    key={tab.value || 'all'}
                                    type="button"
                                    role="tab"
                                    aria-selected={active}
                                    onClick={() => apply({ type: tab.value })}
                                    className={cn(
                                        '-mb-px flex shrink-0 items-center gap-1.5 border-b-2 px-3 pt-1.5 pb-2.5 text-[13px] font-medium whitespace-nowrap',
                                        active
                                            ? 'border-tide text-tide-ink'
                                            : 'border-transparent text-ink-muted hover:text-ink',
                                    )}
                                >
                                    {tab.label}
                                    <span
                                        className={cn(
                                            'rounded-full px-1.5 text-xs tabular-nums',
                                            active
                                                ? 'bg-tide-soft'
                                                : 'bg-surface-sunken',
                                        )}
                                    >
                                        {tab.count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                        <label className="flex h-control-sm w-full items-center gap-2 rounded-md border border-line-strong bg-surface px-2.5 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus sm:w-64">
                            <Search
                                className="size-4 text-ink-muted"
                                aria-hidden="true"
                            />
                            <input
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Name, mobile, email or city"
                                aria-label="Search customers"
                                className="min-w-0 flex-1 bg-transparent text-[13px] text-ink outline-none placeholder:text-ink-muted"
                            />
                        </label>
                        {filterSelect(
                            'requirement',
                            'Any requirement',
                            requirementOptions,
                        )}
                        {cityOptions.length > 0 &&
                            filterSelect('city', 'Any city', cityOptions)}
                        {filterSelect('source', 'Any source', options.sources)}
                        {can.manage &&
                            filterSelect('agent', 'Any manager', teamOptions)}
                        {hasFilters && (
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-tide-ink"
                                onClick={() => {
                                    setQuery('');
                                    setSelected(new Set());
                                    router.get(
                                        customersIndex().url,
                                        clean({
                                            type: filters.type,
                                            sort: filters.sort,
                                        }),
                                        { preserveState: true, replace: true },
                                    );
                                }}
                            >
                                <X />
                                Clear filters
                            </Button>
                        )}
                        <SelectInput
                            aria-label="Sort customers"
                            options={sortOptions}
                            value={filters.sort ?? 'latest'}
                            onChange={(e) =>
                                apply({
                                    sort:
                                        e.target.value === 'latest'
                                            ? ''
                                            : e.target.value,
                                })
                            }
                            className="h-control-sm w-auto text-[13px]"
                        />
                    </div>

                    {can.manage && selected.size > 0 && (
                        <div
                            className="flex flex-wrap items-center gap-2 border-b border-line bg-tide-soft px-4 py-2.5 text-[13px]"
                            role="region"
                            aria-label="Bulk actions"
                        >
                            <span className="mr-1 font-medium text-tide-ink tabular-nums">
                                {selected.size} selected
                            </span>
                            <SelectInput
                                aria-label="Assign selected customers to"
                                options={teamOptions}
                                placeholder="Assign to…"
                                value=""
                                disabled={busy}
                                onChange={(e) =>
                                    runBulk({
                                        action: 'assign',
                                        assigned_to:
                                            e.target.value === 'unassigned'
                                                ? null
                                                : Number(e.target.value),
                                    })
                                }
                                className="h-control-sm w-auto min-w-36 text-[13px]"
                            />
                            <SelectInput
                                aria-label="Move selected customers to a project"
                                options={[
                                    ...projectScope.list.map((p) => ({
                                        value: String(p.id),
                                        label: p.name,
                                    })),
                                    { value: 'none', label: 'Whole group' },
                                ]}
                                placeholder="Move to project…"
                                value=""
                                disabled={
                                    busy || projectScope.list.length === 0
                                }
                                onChange={(e) =>
                                    e.target.value &&
                                    runBulk({
                                        action: 'project',
                                        project_id:
                                            e.target.value === 'none'
                                                ? null
                                                : Number(e.target.value),
                                    })
                                }
                                className="h-control-sm w-auto min-w-36 text-[13px]"
                            />
                            <SelectInput
                                aria-label="Change type of selected customers"
                                options={options.types}
                                placeholder="Change type to…"
                                value=""
                                disabled={busy}
                                onChange={(e) =>
                                    e.target.value &&
                                    runBulk({
                                        action: 'type',
                                        type: e.target.value,
                                    })
                                }
                                className="h-control-sm w-auto min-w-36 text-[13px]"
                            />
                            <Button
                                size="sm"
                                variant="outline"
                                className="bg-surface text-coral-ink"
                                disabled={busy}
                                onClick={() => setConfirmDelete(true)}
                            >
                                Delete
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                className="ml-auto text-tide-ink"
                                onClick={() => setSelected(new Set())}
                            >
                                Clear selection
                            </Button>
                        </div>
                    )}

                    <DataTable
                        columns={columns}
                        rows={customers.data}
                        rowKey={(c) => String(c.id)}
                        rowLabel={(c) => c.name}
                        onOpen={(c) => router.visit(customerShow(c.id).url)}
                        selection={
                            can.manage
                                ? { selected, onChange: setSelected }
                                : undefined
                        }
                        empty={
                            <EmptyState
                                icon={Contact}
                                title={
                                    total === 0 && !hasFilters
                                        ? 'No customers yet'
                                        : 'No customers match these filters'
                                }
                                description={
                                    total === 0 && !hasFilters
                                        ? 'Add a buyer, seller, investor, tenant or landlord. Leads you mark as converted appear here on their own.'
                                        : 'Try another type, or clear the filters.'
                                }
                                action={
                                    total === 0 && !hasFilters && can.create ? (
                                        <Button
                                            onClick={() => setFormOpen(true)}
                                        >
                                            <Plus />
                                            Add customer
                                        </Button>
                                    ) : undefined
                                }
                            />
                        }
                    />
                    <Pagination page={customers} noun="customers" />
                </Panel>
            </div>

            <CustomerFormSheet
                open={formOpen}
                onOpenChange={setFormOpen}
                team={team}
                options={options}
                canAssign={can.manage}
            />
            {can.manage && (
                <CsvImportDialog
                    open={importOpen}
                    onOpenChange={setImportOpen}
                    noun="customers"
                    description="Upload a CSV file with one customer per row. Name and mobile are required; the requirement columns are optional. Rows with a mobile number you already have are skipped."
                    form={upload.form()}
                    templateUrl={template.url()}
                />
            )}
            <ImportResultDialog
                result={importResult}
                onClose={() => setImportResult(null)}
                noun="customers"
            />
            <ConfirmDialog
                open={confirmDelete}
                onOpenChange={setConfirmDelete}
                title={`Delete ${selected.size} ${selected.size === 1 ? 'customer' : 'customers'}?`}
                description="Deleted customers disappear from lists. Their linked leads stay. An administrator can restore them from the database if needed."
                confirmLabel={`Delete ${selected.size === 1 ? 'customer' : 'customers'}`}
                processing={busy}
                onConfirm={() => runBulk({ action: 'delete' })}
            />
        </>
    );
}

CustomersIndex.layout = {
    breadcrumbs: [{ title: 'Customers', href: customersIndex() }],
};
