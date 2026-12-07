import { Head, router } from '@inertiajs/react';
import { Building2, Download, Plus, Search, Upload, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import {
    CsvImportDialog,
    ImportResultDialog,
} from '@/components/csv-import-dialog';
import { PropertyCard } from '@/components/properties/property-card';
import { PropertyFormSheet } from '@/components/properties/property-form-sheet';
import { RenameDialog } from '@/components/properties/rename-dialog';
import { Button } from '@/components/ui/button';
import {
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
} from '@/design-system';
import { cn } from '@/lib/utils';
import { bulk, index as propertiesIndex } from '@/routes/properties';
import { download, template, upload } from '@/routes/properties/csv';
import type {
    Agent,
    ImportResult,
    Option,
    Paginated,
    Property,
    PropertyFilterKey,
    PropertyFilters,
    PropertyOptions,
} from '@/types/crm';

type Props = {
    properties: Paginated<Property>;
    counts: Partial<Record<string, number>>;
    filters: PropertyFilters;
    cities: string[];
    team: Agent[];
    owners: Option[];
    options: PropertyOptions;
    can: { create: boolean; manage: boolean };
};

const sortOptions = [
    { value: 'latest', label: 'Newest first' },
    { value: 'oldest', label: 'Oldest first' },
    { value: 'price_low', label: 'Price, low to high' },
    { value: 'price_high', label: 'Price, high to low' },
    { value: 'unit', label: 'Unit number' },
    { value: 'area', label: 'Largest first' },
];

const bhkOptions = [1, 2, 3, 4, 5].map((n) => ({
    value: String(n),
    label: n === 5 ? '5+ BHK' : `${n} BHK`,
}));

const clean = (f: PropertyFilters): PropertyFilters =>
    Object.fromEntries(
        Object.entries(f).filter(([, v]) => v !== undefined && v !== ''),
    ) as PropertyFilters;

export default function PropertiesIndex({
    properties,
    counts,
    filters,
    cities,
    team,
    owners,
    options,
    can,
}: Props) {
    const [query, setQuery] = useState(filters.q ?? '');
    const [minPrice, setMinPrice] = useState(filters.min_price ?? '');
    const [maxPrice, setMaxPrice] = useState(filters.max_price ?? '');
    const [selected, setSelected] = useState<Set<number>>(new Set());
    const [formOpen, setFormOpen] = useState(false);
    const [importOpen, setImportOpen] = useState(false);
    const [importResult, setImportResult] = useState<ImportResult | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [busy, setBusy] = useState(false);
    const [renaming, setRenaming] = useState<Property | null>(null);
    const firstRender = useRef(true);

    const apply = (next: PropertyFilters) => {
        setSelected(new Set());
        router.get(propertiesIndex().url, clean({ ...filters, ...next }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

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

    useEffect(() => {
        if (
            can.create &&
            new URLSearchParams(window.location.search).has('new')
        ) {
            setFormOpen(true);
        }
    }, [can.create]);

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
        Object.keys(clean({ ...filters, status: undefined, sort: undefined }))
            .length > 0;
    const teamOptions = useMemo(
        () => [
            { value: 'unassigned', label: 'Unassigned' },
            ...team.map((a) => ({ value: String(a.id), label: a.name })),
        ],
        [team],
    );
    const exportUrl = `${download().url}?${new URLSearchParams(clean(filters) as Record<string, string>).toString()}`;
    const allOnPage =
        properties.data.length > 0 &&
        properties.data.every((p) => selected.has(p.id));

    const runBulk = (data: Record<string, unknown>) => {
        setBusy(true);
        router.post(
            bulk().url,
            { ids: [...selected], ...data },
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
        key: PropertyFilterKey,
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
                'h-control-sm w-auto min-w-32 text-[13px]',
                filters[key] && 'border-tide bg-tide-soft text-tide-ink',
            )}
        />
    );

    const priceInput = (
        label: string,
        value: string,
        set: (v: string) => void,
        key: 'min_price' | 'max_price',
    ) => (
        <label
            className={cn(
                'flex h-control-sm w-32 items-center gap-1.5 rounded-md border bg-surface px-2 text-[13px] focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus',
                filters[key]
                    ? 'border-tide bg-tide-soft'
                    : 'border-line-strong',
            )}
        >
            <span className="text-ink-muted">₹</span>
            <input
                value={value}
                onChange={(e) => set(e.target.value.replace(/[^\d,]/g, ''))}
                onBlur={() =>
                    value !== (filters[key] ?? '') && apply({ [key]: value })
                }
                onKeyDown={(e) => e.key === 'Enter' && apply({ [key]: value })}
                placeholder={label}
                aria-label={`${label} in rupees`}
                inputMode="numeric"
                className="min-w-0 flex-1 bg-transparent text-ink tabular-nums outline-none placeholder:text-ink-muted"
            />
        </label>
    );

    return (
        <>
            <Head title="Properties" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Properties"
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
                                    Add listing
                                </Button>
                            )}
                        </>
                    }
                />

                <Panel>
                    <div
                        className="flex gap-1 overflow-x-auto border-b border-line px-3 pt-2"
                        role="tablist"
                        aria-label="Filter by status"
                    >
                        {[
                            { value: '', label: 'All', count: total },
                            ...options.statuses.map((s) => ({
                                value: s.value,
                                label: s.label,
                                count: counts[s.value] ?? 0,
                            })),
                        ].map((tab) => {
                            const active = (filters.status ?? '') === tab.value;

                            return (
                                <button
                                    key={tab.value || 'all'}
                                    type="button"
                                    role="tab"
                                    aria-selected={active}
                                    onClick={() => apply({ status: tab.value })}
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

                    <div className="flex flex-wrap items-center gap-2 px-4 py-3">
                        <label className="flex h-control-sm w-full items-center gap-2 rounded-md border border-line-strong bg-surface px-2.5 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus sm:w-60">
                            <Search
                                className="size-4 text-ink-muted"
                                aria-hidden="true"
                            />
                            <input
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Name, reference or locality"
                                aria-label="Search listings"
                                className="min-w-0 flex-1 bg-transparent text-[13px] text-ink outline-none placeholder:text-ink-muted"
                            />
                        </label>
                        {filterSelect(
                            'listing',
                            'Sale or rent',
                            options.listingTypes,
                        )}
                        {filterSelect(
                            'type',
                            'Any type',
                            options.propertyTypes,
                        )}
                        {filterSelect('bhk', 'Any BHK', bhkOptions)}
                        {cities.length > 0 &&
                            filterSelect(
                                'city',
                                'Any city',
                                cities.map((c) => ({ value: c, label: c })),
                            )}
                        {priceInput(
                            'Min price',
                            minPrice,
                            setMinPrice,
                            'min_price',
                        )}
                        {priceInput(
                            'Max price',
                            maxPrice,
                            setMaxPrice,
                            'max_price',
                        )}
                        {can.manage &&
                            filterSelect('agent', 'Any agent', teamOptions)}
                        {hasFilters && (
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-tide-ink"
                                onClick={() => {
                                    setQuery('');
                                    setMinPrice('');
                                    setMaxPrice('');
                                    setSelected(new Set());
                                    router.get(
                                        propertiesIndex().url,
                                        clean({
                                            status: filters.status,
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
                            aria-label="Sort listings"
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
                            wrapperClassName="ml-auto"
                        />
                    </div>

                    {can.manage && properties.data.length > 0 && (
                        <div
                            className={cn(
                                'flex flex-wrap items-center gap-2 border-t border-line px-4 py-2 text-[13px]',
                                selected.size > 0 && 'bg-tide-soft',
                            )}
                            role="region"
                            aria-label="Bulk actions"
                        >
                            <label className="mr-1 flex items-center gap-2 font-medium text-ink">
                                <input
                                    type="checkbox"
                                    checked={allOnPage}
                                    onChange={(e) =>
                                        setSelected(
                                            e.target.checked
                                                ? new Set(
                                                      properties.data.map(
                                                          (p) => p.id,
                                                      ),
                                                  )
                                                : new Set(),
                                        )
                                    }
                                    className="size-4 accent-tide"
                                />
                                {selected.size > 0 ? (
                                    <span className="text-tide-ink tabular-nums">
                                        {selected.size} selected
                                    </span>
                                ) : (
                                    'Select all on this page'
                                )}
                            </label>
                            {selected.size > 0 && (
                                <>
                                    <SelectInput
                                        aria-label="Assign selected listings to"
                                        options={teamOptions}
                                        placeholder="Assign to…"
                                        value=""
                                        disabled={busy}
                                        onChange={(e) =>
                                            runBulk({
                                                action: 'assign',
                                                assigned_to:
                                                    e.target.value ===
                                                    'unassigned'
                                                        ? null
                                                        : Number(
                                                              e.target.value,
                                                          ),
                                            })
                                        }
                                        className="h-control-sm w-auto min-w-36 text-[13px]"
                                    />
                                    <SelectInput
                                        aria-label="Change status of selected listings"
                                        options={options.statuses.filter(
                                            (s) =>
                                                s.value === 'available' ||
                                                s.value === 'withdrawn',
                                        )}
                                        placeholder="Mark as…"
                                        value=""
                                        disabled={busy}
                                        onChange={(e) =>
                                            e.target.value &&
                                            runBulk({
                                                action: 'status',
                                                status: e.target.value,
                                            })
                                        }
                                        className="h-control-sm w-auto min-w-32 text-[13px]"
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
                                </>
                            )}
                        </div>
                    )}
                </Panel>

                {properties.data.length === 0 ? (
                    <Panel>
                        <EmptyState
                            icon={Building2}
                            title={
                                total === 0 && !hasFilters
                                    ? 'No listings yet'
                                    : 'No listings match these filters'
                            }
                            description={
                                total === 0 && !hasFilters
                                    ? 'Add the properties you sell or rent out, with photos, so you can share them and match them to customers.'
                                    : 'Try another status, or clear the filters.'
                            }
                            action={
                                total === 0 && !hasFilters && can.create ? (
                                    <Button onClick={() => setFormOpen(true)}>
                                        <Plus />
                                        Add listing
                                    </Button>
                                ) : undefined
                            }
                        />
                    </Panel>
                ) : (
                    <>
                        <ul
                            className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                            aria-label="Listings"
                        >
                            {properties.data.map((p) => (
                                <li
                                    key={p.id}
                                    className="flex [&>article]:w-full"
                                >
                                    <PropertyCard
                                        property={p}
                                        selected={
                                            can.manage
                                                ? selected.has(p.id)
                                                : undefined
                                        }
                                        onSelectedChange={
                                            can.manage
                                                ? (on) => {
                                                      const next = new Set(
                                                          selected,
                                                      );
                                                      if (on) {
                                                          next.add(p.id);
                                                      } else {
                                                          next.delete(p.id);
                                                      }

                                                      setSelected(next);
                                                  }
                                                : undefined
                                        }
                                        onRename={
                                            can.manage
                                                ? () => setRenaming(p)
                                                : undefined
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                        <Panel>
                            <Pagination page={properties} noun="listings" />
                        </Panel>
                    </>
                )}
            </div>

            <PropertyFormSheet
                open={formOpen}
                onOpenChange={setFormOpen}
                team={team}
                owners={owners}
                options={options}
                canAssign={can.manage}
            />
            {can.manage && (
                <CsvImportDialog
                    open={importOpen}
                    onOpenChange={setImportOpen}
                    noun="listings"
                    description="Upload a CSV file with one listing per row. Name, listing type, property type, price and locality are required. Add photos on each listing afterwards."
                    form={upload.form()}
                    templateUrl={template.url()}
                />
            )}
            <ImportResultDialog
                result={importResult}
                onClose={() => setImportResult(null)}
                noun="listings"
            />
            <ConfirmDialog
                open={confirmDelete}
                onOpenChange={setConfirmDelete}
                title={`Delete ${selected.size} ${selected.size === 1 ? 'listing' : 'listings'}?`}
                description="Deleted listings disappear from lists and matches. Leads that asked about them keep their notes."
                confirmLabel={`Delete ${selected.size === 1 ? 'listing' : 'listings'}`}
                processing={busy}
                onConfirm={() => runBulk({ action: 'delete' })}
            />
            {renaming && (
                <RenameDialog
                    property={renaming}
                    onOpenChange={(open) => !open && setRenaming(null)}
                />
            )}
        </>
    );
}

PropertiesIndex.layout = {
    breadcrumbs: [{ title: 'Properties', href: propertiesIndex() }],
};
