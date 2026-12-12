import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Download,
    Eye,
    File,
    FileImage,
    FileSpreadsheet,
    FileText,
    MoreHorizontal,
    Pencil,
    Trash2,
} from 'lucide-react';
import { subjectHref } from '@/components/follow-ups/follow-up-row';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { StatusBadge } from '@/design-system';
import { formatBytes } from '@/lib/documents';
import { formatDate } from '@/lib/format';
import { show as bookingShow } from '@/routes/bookings';
import { file } from '@/routes/documents';
import type { DocumentFile, RecordRef } from '@/types/crm';

const kindIcons: Record<DocumentFile['kind'], LucideIcon> = {
    pdf: FileText,
    image: FileImage,
    sheet: FileSpreadsheet,
    doc: FileText,
    other: File,
};

function recordHref(record: RecordRef): string {
    return record.kind === 'booking'
        ? bookingShow(record.id).url
        : subjectHref({ ...record, kind: record.kind });
}

/** One file: what it is, whose it is, and a way to open it. */
export function DocumentRow({
    document,
    showRecord = true,
    onEdit,
    onRemove,
}: {
    document: DocumentFile;
    showRecord?: boolean;
    onEdit?: () => void;
    onRemove?: () => void;
}) {
    const Icon = kindIcons[document.kind];
    const openUrl = file(document.id).url;
    const downloadUrl = `${openUrl}?download=1`;

    return (
        <li className="flex items-start gap-3 px-4 py-3">
            <span
                aria-hidden="true"
                className="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-md bg-surface-sunken text-ink-muted"
            >
                <Icon className="size-4" />
            </span>
            <div className="min-w-0 flex-1">
                <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                    <a
                        href={openUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="min-w-0 truncate font-medium text-ink hover:underline"
                    >
                        {document.name}
                    </a>
                    <StatusBadge>{document.category.short}</StatusBadge>
                    {document.expiresOn && (
                        <StatusBadge
                            tone={document.expired ? 'coral' : 'neutral'}
                        >
                            {document.expired ? 'Expired' : 'Valid till'}{' '}
                            {formatDate(document.expiresOn)}
                        </StatusBadge>
                    )}
                </p>
                {showRecord && (
                    <p className="text-sm text-ink-muted">
                        {document.record ? (
                            <>
                                <Link
                                    href={recordHref(document.record)}
                                    className="text-ink hover:underline"
                                >
                                    {document.record.name}
                                </Link>{' '}
                                {document.record.label}
                            </>
                        ) : (
                            'Group document'
                        )}
                        {document.project ? `, ${document.project.name}` : ''}
                    </p>
                )}
                <p className="text-xs text-ink-muted">
                    {formatBytes(document.size)}, added{' '}
                    {formatDate(document.createdAt)}
                    {document.uploadedBy ? ` by ${document.uploadedBy}` : ''}
                </p>
                {document.notes && (
                    <p className="mt-0.5 text-sm text-ink-muted">
                        {document.notes}
                    </p>
                )}
            </div>
            <div className="flex shrink-0 items-center gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-8 text-ink-muted"
                    asChild
                >
                    <a
                        href={downloadUrl}
                        aria-label={`Download ${document.name}`}
                    >
                        <Download />
                    </a>
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8 text-ink-muted"
                            aria-label="More actions"
                        >
                            <MoreHorizontal />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="min-w-44">
                        <DropdownMenuItem asChild>
                            <a
                                href={openUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Eye />
                                {document.inline ? 'Open' : 'Open or download'}
                            </a>
                        </DropdownMenuItem>
                        {document.canEdit && onEdit && (
                            <DropdownMenuItem onSelect={onEdit}>
                                <Pencil />
                                Edit details
                            </DropdownMenuItem>
                        )}
                        {document.canEdit && onRemove && (
                            <DropdownMenuItem
                                className="text-coral-ink"
                                onSelect={onRemove}
                            >
                                <Trash2 />
                                Remove
                            </DropdownMenuItem>
                        )}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </li>
    );
}
