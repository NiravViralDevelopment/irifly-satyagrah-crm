import { Head, router } from '@inertiajs/react';
import { FolderOpen, Search, Upload } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Tile } from '@/components/construction/tile';
import { DocumentRow } from '@/components/documents/document-row';
import { DocumentSheet } from '@/components/documents/document-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
} from '@/design-system';
import { formatBytes } from '@/lib/documents';
import { destroy, index as documentsIndex } from '@/routes/documents';
import type { DocumentFile, DocumentOptions, Paginated } from '@/types/crm';

type Filters = { q: string; category: string; kind: string; expired: boolean };

type Props = {
    documents: Paginated<DocumentFile>;
    totals: { count: number; bytes: number; expired: number };
    filters: Filters;
    options: DocumentOptions;
    can: { groupFiles: boolean };
};

const kinds = [
    { value: 'lead', label: 'On leads' },
    { value: 'customer', label: 'On customers' },
    { value: 'property', label: 'On listings' },
    { value: 'booking', label: 'On sales' },
    { value: 'group', label: 'Group documents' },
];

export default function DocumentsIndex({
    documents,
    totals,
    filters,
    options,
    can,
}: Props) {
    const [q, setQ] = useState(filters.q);
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<DocumentFile | null>(null);
    const [removing, setRemoving] = useState<DocumentFile | null>(null);
    const [busy, setBusy] = useState(false);

    const apply = (next: Partial<Filters>) =>
        router.get(
            documentsIndex().url,
            Object.fromEntries(
                Object.entries({ ...filters, ...next })
                    .filter(([, v]) => v)
                    .map(([k, v]) => [k, v === true ? '1' : v]),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    const filtered = Boolean(
        filters.q || filters.category || filters.kind || filters.expired,
    );

    return (
        <>
            <Head title="Documents" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Documents"
                    description="Agreements, ID proofs, receipts and approvals, each kept with the record it belongs to."
                    actions={
                        <Button onClick={() => setAdding(true)}>
                            <Upload />
                            Add document
                        </Button>
                    }
                />

                <div className="grid grid-cols-3 gap-2 sm:gap-3">
                    <Tile
                        label="Files"
                        value={String(totals.count)}
                        hint="That you can see"
                    />
                    <Tile
                        label="Space used"
                        value={formatBytes(totals.bytes)}
                        hint="Across those files"
                    />
                    <Tile
                        label="Past their validity date"
                        value={String(totals.expired)}
                        hint={
                            totals.expired > 0
                                ? 'Ask for fresh copies'
                                : 'Nothing has expired'
                        }
                        tone={totals.expired > 0 ? 'amber' : undefined}
                    />
                </div>

                <Panel>
                    <div className="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                        <form
                            className="relative min-w-56 flex-1"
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
                                placeholder="Search by file, name or sale number"
                                aria-label="Search documents"
                                className="pl-8"
                            />
                        </form>
                        <SelectInput
                            aria-label="Kind of document"
                            wrapperClassName="w-52"
                            value={filters.category}
                            onChange={(e) =>
                                apply({ category: e.target.value })
                            }
                            placeholder="Every kind"
                            options={options.categories}
                        />
                        <SelectInput
                            aria-label="Kept on"
                            wrapperClassName="w-44"
                            value={filters.kind}
                            onChange={(e) => apply({ kind: e.target.value })}
                            placeholder="Kept anywhere"
                            options={kinds}
                        />
                        <label className="flex items-center gap-2 px-1 text-sm text-ink">
                            <input
                                type="checkbox"
                                className="size-4 accent-tide"
                                checked={filters.expired}
                                onChange={(e) =>
                                    apply({ expired: e.target.checked })
                                }
                            />
                            Expired only
                        </label>
                        {filtered && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setQ('');
                                    router.get(
                                        documentsIndex().url,
                                        {},
                                        { replace: true },
                                    );
                                }}
                            >
                                Clear
                            </Button>
                        )}
                    </div>

                    {documents.data.length === 0 ? (
                        <EmptyState
                            icon={FolderOpen}
                            title={
                                filtered
                                    ? 'No documents match'
                                    : 'No documents yet'
                            }
                            description={
                                filtered
                                    ? 'Try another name or clear the filters.'
                                    : 'Upload agreements, ID proofs and receipts here, or from a lead, customer, listing or sale.'
                            }
                            action={
                                !filtered && (
                                    <Button
                                        variant="outline"
                                        onClick={() => setAdding(true)}
                                    >
                                        <Upload />
                                        Add document
                                    </Button>
                                )
                            }
                        />
                    ) : (
                        <ul className="divide-y divide-line">
                            {documents.data.map((d) => (
                                <DocumentRow
                                    key={d.id}
                                    document={d}
                                    onEdit={() => setEditing(d)}
                                    onRemove={() => setRemoving(d)}
                                />
                            ))}
                        </ul>
                    )}
                    <Pagination page={documents} noun="documents" />
                </Panel>
            </div>

            <DocumentSheet
                key={editing ? `edit-${editing.id}` : adding ? 'new' : 'closed'}
                open={adding || editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAdding(false);
                        setEditing(null);
                    }
                }}
                document={editing}
                options={options}
                allowGroup={can.groupFiles}
            />
            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
                title="Remove this file?"
                description={`${removing?.name ?? 'The file'} is deleted for everyone. This cannot be undone.`}
                confirmLabel="Remove file"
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
