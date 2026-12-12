import { Link, router } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { DocumentRow } from '@/components/documents/document-row';
import { DocumentSheet } from '@/components/documents/document-sheet';
import { Button } from '@/components/ui/button';
import { Panel } from '@/design-system';
import { destroy, index as documentsIndex } from '@/routes/documents';
import type { DocumentFile, RecordDocuments, RecordRef } from '@/types/crm';

/** Files on a lead, customer, listing or sale, with a button to add one. */
export function RecordDocumentsPanel({
    record,
    documents,
    canAdd,
}: {
    record: RecordRef;
    documents: RecordDocuments;
    canAdd: boolean;
}) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<DocumentFile | null>(null);
    const [removing, setRemoving] = useState<DocumentFile | null>(null);
    const [busy, setBusy] = useState(false);

    if (!documents.enabled) {
        return null;
    }

    return (
        <Panel
            title="Documents"
            actions={
                <>
                    <Link
                        href={documentsIndex()}
                        className="text-xs font-medium text-tide-ink hover:underline"
                    >
                        All documents
                    </Link>
                    {canAdd && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setAdding(true)}
                        >
                            <Upload />
                            Add file
                        </Button>
                    )}
                </>
            }
        >
            {documents.items.length === 0 ? (
                <p className="px-4 py-3 text-sm text-ink-muted">
                    No files yet. Keep agreements, ID proofs and receipts here.
                </p>
            ) : (
                <ul className="divide-y divide-line">
                    {documents.items.map((d) => (
                        <DocumentRow
                            key={d.id}
                            document={d}
                            showRecord={false}
                            onEdit={() => setEditing(d)}
                            onRemove={() => setRemoving(d)}
                        />
                    ))}
                </ul>
            )}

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
                record={record}
                options={documents.options}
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
        </Panel>
    );
}
