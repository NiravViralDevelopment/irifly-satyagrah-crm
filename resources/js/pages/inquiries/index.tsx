import { Head, router } from '@inertiajs/react';
import {
    Download,
    MessageSquareText,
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
import { InquiryFormSheet } from '@/components/inquiries/inquiry-form-sheet';
import { Button } from '@/components/ui/button';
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
import { formatDate, formatPhoneIN, formatTime } from '@/lib/format';
import {
    formatDuration,
    inquiryAbout,
    isLate,
    waitingFor,
} from '@/lib/inquiry';
import { cn } from '@/lib/utils';
import {
    bulk,
    index as inquiriesIndex,
    show as inquiryShow,
} from '@/routes/inquiries';
import { download, template, upload } from '@/routes/inquiries/csv';
import type {
    Agent,
    ImportResult,
    Inquiry,
    InquiryFilterKey,
    InquiryFilters,
    InquiryOptions,
    InquirySummary,
    Option,
    Paginated,
} from '@/types/crm';

type Props = {
    inquiries: Paginated<Inquiry>;
    counts: Partial<Record<string, number>>;
    summary: InquirySummary;
    filters: InquiryFilters;
    team: Agent[];
    propertyChoices: Option[];
    options: InquiryOptions;
    can: { create: boolean; manage: boolean };
};

const clean = (f: InquiryFilters): InquiryFilters =>
    Object.fromEntries(
        Object.entries(f).filter(([, v]) => v !== undefined && v !== ''),
    ) as InquiryFilters;

const columns: Column<Inquiry>[] = [
    {
        key: 'person',
        header: 'From',
        className: 'min-w-44 whitespace-nowrap',
        cell: (i) => (
            <>
                <span className="font-medium text-ink">{i.name}</span>
                <span className="block text-[13px] text-ink-muted tabular-nums">
                    {formatPhoneIN(i.mobile)}
                </span>
            </>
        ),
    },
    {
        key: 'about',
        header: 'About',
        className: 'hidden md:table-cell max-w-md',
        cell: (i) => (
            <>
                <span className="line-clamp-1 text-ink">{inquiryAbout(i)}</span>
                {i.message && (i.property || i.intent) && (
                    <span className="line-clamp-1 text-[13px] text-ink-muted">
                        {i.message}
                    </span>
                )}
            </>
        ),
    },
    {
        key: 'channel',
        header: 'Came in by',
        className: 'hidden lg:table-cell whitespace-nowrap',
        cell: (i) => <span className="text-ink-muted">{i.channel.label}</span>,
    },
    {
        key: 'received',
        header: 'Received',
        className: 'whitespace-nowrap',
        cell: (i) =>
            i.status.value === 'new' ? (
                <span
                    className={cn(
                        'tabular-nums',
                        isLate(i.receivedAt)
                            ? 'font-medium text-coral-ink'
                            : 'text-ink',
                    )}
                >
                    Waiting {waitingFor(i.receivedAt)}
                </span>
            ) : (
                <span className="text-ink tabular-nums">
                    {formatDate(i.receivedAt).slice(0, 6)},{' '}
                    {formatTime(i.receivedAt)}
                </span>
            ),
    },
    {
        key: 'status',
        header: 'Status',
        cell: (i) => (
            <StatusBadge tone={i.status.tone}>{i.status.label}</StatusBadge>
        ),
    },
    {
        key: 'agent',
        header: 'Agent',
        cell: (i) =>
            i.assignee ? (
                <OwnerAvatar
                    initials={i.assignee.initials}
                    name={i.assignee.name}
                    avatar={i.assignee.avatar}
                />
            ) : (
                <span className="text-[13px] text-ink-muted">Unassigned</span>
            ),
    },
];

export default function InquiriesIndex({
    inquiries,
    counts,
    summary,
    filters,
    team,
    propertyChoices,
    options,
    can,
}: Props) {
    const [query, setQuery] = useState(filters.q ?? '');
    const [selected, setSelected] = useState<Set<string>>(new Set());
    const [formOpen, setFormOpen] = useState(false);
    const [defaultProperty, setDefaultProperty] = useState<string | null>(null);
    const [importOpen, setImportOpen] = useState(false);
    const [importResult, setImportResult] = useState<ImportResult | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [busy, setBusy] = useState(false);
    const firstRender = useRef(true);

    const apply = (next: InquiryFilters) => {
        setSelected(new Set());
        router.get(inquiriesIndex().url, clean({ ...filters, ...next }), {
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

    // "New inquiry" from the top bar or a listing's page opens the form here.
    useEffect(() => {
        const params = new URLSearchParams(window.location.search);

        if (can.create && params.has('new')) {
            setDefaultProperty(params.get('listing'));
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
    const open = (counts.new ?? 0) + (counts.in_progress ?? 0);
    const hasFilters =
        Object.keys(clean({ ...filters, status: undefined })).length > 0;
    const teamOptions = useMemo(
        () => [
            { value: 'unassigned', label: 'Unassigned' },
            ...team.map((a) => ({ value: String(a.id), label: a.name })),
        ],
        [team],
    );
    const exportUrl = `${download().url}?${new URLSearchParams(clean(filters) as Record<string, string>).toString()}`;

    const headline = [
        summary.waiting === 0
            ? 'Every inquiry has a reply.'
            : `${summary.waiting} waiting for a reply${summary.oldestWaitingAt ? `, the oldest for ${waitingFor(summary.oldestWaitingAt)}` : ''}.`,
        summary.averageReplySeconds !== null
            ? `First replies took ${formatDuration(summary.averageReplySeconds)} on average over the last 30 days.`
            : null,
    ]
        .filter(Boolean)
        .join(' ');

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
        key: InquiryFilterKey,
        label: string,
        opts: Option[],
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
            <Head title="Inquiries" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Inquiries"
                    count={total}
                    description={headline}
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
                                <Button
                                    onClick={() => {
                                        setDefaultProperty(null);
                                        setFormOpen(true);
                                    }}
                                >
                                    <Plus />
                                    Record inquiry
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
                            { value: 'open', label: 'Open', count: open },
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
                                            tab.value === 'new' && tab.count > 0
                                                ? 'bg-amber-soft text-amber-ink'
                                                : active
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
                                placeholder="Name, mobile, reference or message"
                                aria-label="Search inquiries"
                                className="min-w-0 flex-1 bg-transparent text-[13px] text-ink outline-none placeholder:text-ink-muted"
                            />
                        </label>
                        {filterSelect(
                            'channel',
                            'Any channel',
                            options.channels,
                        )}
                        {filterSelect(
                            'intent',
                            'Any need',
                            options.intents.map((o) => ({
                                value: o.value,
                                label: o.label.replace(
                                    /^Wants to (.)/,
                                    (_, c: string) => c.toUpperCase(),
                                ),
                            })),
                        )}
                        {propertyChoices.length > 0 &&
                            filterSelect(
                                'property',
                                'Any listing',
                                propertyChoices,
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
                                    setSelected(new Set());
                                    router.get(
                                        inquiriesIndex().url,
                                        clean({ status: filters.status }),
                                        {
                                            preserveState: true,
                                            replace: true,
                                        },
                                    );
                                }}
                            >
                                <X />
                                Clear filters
                            </Button>
                        )}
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
                                aria-label="Assign selected inquiries to"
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
                                aria-label="Change status of selected inquiries"
                                options={options.statuses}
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
                        </div>
                    )}

                    <DataTable
                        columns={columns}
                        rows={inquiries.data}
                        rowKey={(i) => String(i.id)}
                        rowLabel={(i) => `${i.reference} from ${i.name}`}
                        onOpen={(i) => router.visit(inquiryShow(i.id).url)}
                        selection={
                            can.manage
                                ? { selected, onChange: setSelected }
                                : undefined
                        }
                        empty={
                            <EmptyState
                                icon={MessageSquareText}
                                title={
                                    total === 0 && !hasFilters
                                        ? 'No inquiries yet'
                                        : 'No inquiries match these filters'
                                }
                                description={
                                    total === 0 && !hasFilters
                                        ? 'Record calls, walk-ins and portal messages here, or import a portal export. Each one is linked to its customer or lead.'
                                        : 'Try another status, or clear the filters.'
                                }
                                action={
                                    total === 0 && !hasFilters && can.create ? (
                                        <Button
                                            onClick={() => setFormOpen(true)}
                                        >
                                            <Plus />
                                            Record inquiry
                                        </Button>
                                    ) : undefined
                                }
                            />
                        }
                    />
                    <Pagination page={inquiries} noun="inquiries" />
                </Panel>
            </div>

            <InquiryFormSheet
                open={formOpen}
                onOpenChange={setFormOpen}
                team={team}
                options={options}
                propertyChoices={propertyChoices}
                canAssign={can.manage}
                defaultPropertyId={defaultProperty}
            />
            {can.manage && (
                <CsvImportDialog
                    open={importOpen}
                    onOpenChange={setImportOpen}
                    noun="inquiries"
                    description="Upload a CSV file, such as an export from a property portal, with one inquiry per row. Name and mobile are required. Each row is linked to its customer or lead, or creates a new lead."
                    form={upload.form()}
                    templateUrl={template.url()}
                />
            )}
            <ImportResultDialog
                result={importResult}
                onClose={() => setImportResult(null)}
                noun="inquiries"
            />
            <ConfirmDialog
                open={confirmDelete}
                onOpenChange={setConfirmDelete}
                title={`Delete ${selected.size} ${selected.size === 1 ? 'inquiry' : 'inquiries'}?`}
                description="Deleted inquiries disappear from lists and reply-time figures. Their leads and customers stay."
                confirmLabel={`Delete ${selected.size === 1 ? 'inquiry' : 'inquiries'}`}
                processing={busy}
                onConfirm={() => runBulk({ action: 'delete' })}
            />
        </>
    );
}

InquiriesIndex.layout = {
    breadcrumbs: [{ title: 'Inquiries', href: inquiriesIndex() }],
};
