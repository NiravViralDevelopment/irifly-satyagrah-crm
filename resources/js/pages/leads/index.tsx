import { Head, router } from '@inertiajs/react';
import { Download, Plus, Upload, UserPlus } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import {
    cleanFilters,
    LeadFilterBar,
} from '@/components/leads/lead-filter-bar';
import { RatingPill } from '@/components/leads/lead-rating';
import {
    ImportResultDialog,
    LeadImportDialog,
} from '@/components/leads/lead-import-dialog';
import { LeadFormSheet } from '@/components/leads/lead-form-sheet';
import { LeadViewSwitch } from '@/components/leads/lead-view-switch';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    DataTable,
    EmptyState,
    OwnerAvatar,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import { describeFollowUp, formatBudget, formatPhoneIN } from '@/lib/format';
import { cn } from '@/lib/utils';
import { bulk, index as leadsIndex, show as leadShow } from '@/routes/leads';
import { download } from '@/routes/leads/csv';
import type {
    Agent,
    ImportResult,
    Lead,
    LeadFilters,
    LeadOptions,
    Option,
    Paginated,
} from '@/types/crm';

type Props = {
    propertyChoices: Option[];
    leads: Paginated<Lead>;
    counts: Partial<Record<string, number>>;
    filters: LeadFilters;
    team: Agent[];
    options: LeadOptions;
    can: { create: boolean; manage: boolean };
};

const sortOptions = [
    { value: 'latest', label: 'Newest first' },
    { value: 'oldest', label: 'Oldest first' },
    { value: 'followup', label: 'Next follow-up' },
    { value: 'name', label: 'Name A to Z' },
    { value: 'budget', label: 'Highest budget' },
];

const clean = cleanFilters;

const columns: Column<Lead>[] = [
    {
        key: 'lead',
        header: 'Lead',
        className: 'min-w-44 whitespace-nowrap',
        cell: (l) => (
            <>
                <span className="flex items-center gap-1.5">
                    <span className="font-medium text-ink">{l.name}</span>
                    <RatingPill rating={l.rating} />
                </span>
                <span className="block text-[13px] text-ink-muted tabular-nums">
                    {formatPhoneIN(l.mobile)}
                </span>
            </>
        ),
    },
    {
        key: 'property',
        header: 'Looking for',
        className: 'hidden md:table-cell',
        cell: (l) => (
            <>
                {l.interestedProperty ?? l.category?.label ?? (
                    <span className="text-ink-muted">Not specified</span>
                )}
                {l.preferredLocation && (
                    <span className="block text-[13px] text-ink-muted">
                        {l.preferredLocation}
                    </span>
                )}
            </>
        ),
    },
    {
        key: 'budget',
        header: 'Budget',
        align: 'right',
        className: 'hidden whitespace-nowrap sm:table-cell',
        cell: (l) =>
            formatBudget(l.budgetFrom, l.budgetTo) ?? (
                <span className="text-ink-muted">Not set</span>
            ),
    },
    {
        key: 'status',
        header: 'Status',
        cell: (l) => (
            <StatusBadge tone={l.status.tone}>{l.status.label}</StatusBadge>
        ),
    },
    {
        key: 'followUp',
        header: 'Next follow-up',
        className: 'whitespace-nowrap',
        cell: (l) => {
            if (!l.nextFollowUpAt) {
                return <span className="text-ink-muted">Not scheduled</span>;
            }

            const f = describeFollowUp(l.nextFollowUpAt);
            const closed =
                l.status.value === 'converted' || l.status.value === 'lost';

            return (
                <span
                    className={cn(
                        'tabular-nums',
                        f.overdue && !closed && 'font-medium text-coral-ink',
                    )}
                >
                    {f.text}
                </span>
            );
        },
    },
    {
        key: 'source',
        header: 'Source',
        className: 'hidden lg:table-cell',
        cell: (l) => <span className="text-ink-muted">{l.source.label}</span>,
    },
    {
        key: 'agent',
        header: 'Agent',
        cell: (l) =>
            l.assignee ? (
                <OwnerAvatar
                    initials={l.assignee.initials}
                    name={l.assignee.name}
                    avatar={l.assignee.avatar}
                />
            ) : (
                <span className="text-[13px] text-ink-muted">Unassigned</span>
            ),
    },
];

export default function LeadsIndex({
    leads,
    counts,
    filters,
    team,
    options,
    propertyChoices,
    can,
}: Props) {
    const [selected, setSelected] = useState<Set<string>>(new Set());
    const [formOpen, setFormOpen] = useState(false);
    const [importOpen, setImportOpen] = useState(false);
    const [importResult, setImportResult] = useState<ImportResult | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [bulkStatus, setBulkStatus] = useState('');
    const [bulkReason, setBulkReason] = useState('');
    const [busy, setBusy] = useState(false);

    const apply = (next: LeadFilters) => {
        setSelected(new Set());
        router.get(leadsIndex().url, clean({ ...filters, ...next }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    // "New lead" from the top bar opens the form here.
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

    const runBulk = (data: Record<string, unknown>) => {
        setBusy(true);
        router.post(
            bulk().url,
            { ids: [...selected].map(Number), ...data },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelected(new Set());
                    setBulkStatus('');
                    setBulkReason('');
                    setConfirmDelete(false);
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <>
            <Head title="Leads" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Leads"
                    count={total}
                    actions={
                        <>
                            <LeadViewSwitch current="list" filters={filters} />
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
                                    Add lead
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

                    <div className="border-b border-line">
                        <LeadFilterBar
                            filters={filters}
                            options={options}
                            team={team}
                            canManage={can.manage}
                            onApply={apply}
                            hasFilters={hasFilters}
                            onClear={() => {
                                setSelected(new Set());
                                router.get(
                                    leadsIndex().url,
                                    clean({
                                        status: filters.status,
                                        sort: filters.sort,
                                    }),
                                    { preserveState: true, replace: true },
                                );
                            }}
                        >
                            <SelectInput
                                aria-label="Sort leads"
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
                        </LeadFilterBar>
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
                                aria-label="Assign selected leads to"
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
                                aria-label="Move selected leads to"
                                options={options.statuses}
                                placeholder="Move to…"
                                value={bulkStatus}
                                disabled={busy}
                                onChange={(e) => {
                                    setBulkStatus(e.target.value);

                                    if (
                                        e.target.value &&
                                        e.target.value !== 'lost'
                                    ) {
                                        runBulk({
                                            action: 'status',
                                            status: e.target.value,
                                        });
                                    }
                                }}
                                className="h-control-sm w-auto min-w-32 text-[13px]"
                            />
                            {bulkStatus === 'lost' && (
                                <>
                                    <Input
                                        aria-label="Reason lost"
                                        placeholder="Reason lost"
                                        value={bulkReason}
                                        onChange={(e) =>
                                            setBulkReason(e.target.value)
                                        }
                                        className="h-control-sm w-48 bg-surface text-[13px]"
                                    />
                                    <Button
                                        size="sm"
                                        disabled={busy || !bulkReason.trim()}
                                        onClick={() =>
                                            runBulk({
                                                action: 'status',
                                                status: 'lost',
                                                lost_reason: bulkReason,
                                            })
                                        }
                                    >
                                        Mark as lost
                                    </Button>
                                </>
                            )}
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
                        rows={leads.data}
                        rowKey={(l) => String(l.id)}
                        rowLabel={(l) => l.name}
                        onOpen={(l) => router.visit(leadShow(l.id).url)}
                        selection={
                            can.manage
                                ? { selected, onChange: setSelected }
                                : undefined
                        }
                        empty={
                            <EmptyState
                                icon={UserPlus}
                                title={
                                    total === 0 && !hasFilters
                                        ? 'No leads yet'
                                        : 'No leads match these filters'
                                }
                                description={
                                    total === 0 && !hasFilters
                                        ? 'Add your first lead, or import a spreadsheet of leads you already have.'
                                        : 'Try another status, or clear the filters.'
                                }
                                action={
                                    total === 0 && !hasFilters && can.create ? (
                                        <Button
                                            onClick={() => setFormOpen(true)}
                                        >
                                            <Plus />
                                            Add lead
                                        </Button>
                                    ) : undefined
                                }
                            />
                        }
                    />
                    <Pagination page={leads} noun="leads" />
                </Panel>
            </div>

            <LeadFormSheet
                open={formOpen}
                onOpenChange={setFormOpen}
                team={team}
                options={options}
                canAssign={can.manage}
                propertyChoices={propertyChoices}
            />
            {can.manage && (
                <LeadImportDialog
                    open={importOpen}
                    onOpenChange={setImportOpen}
                />
            )}
            <ImportResultDialog
                result={importResult}
                onClose={() => setImportResult(null)}
            />
            <ConfirmDialog
                open={confirmDelete}
                onOpenChange={setConfirmDelete}
                title={`Delete ${selected.size} ${selected.size === 1 ? 'lead' : 'leads'}?`}
                description="Deleted leads disappear from lists and reports. An administrator can restore them from the database if needed."
                confirmLabel={`Delete ${selected.size === 1 ? 'lead' : 'leads'}`}
                processing={busy}
                onConfirm={() => runBulk({ action: 'delete' })}
            />
        </>
    );
}

LeadsIndex.layout = {
    breadcrumbs: [{ title: 'Leads', href: leadsIndex() }],
};
