import { Head, Link, router } from '@inertiajs/react';
import {
    ExternalLink,
    MoreHorizontal,
    Pencil,
    Plus,
    Send,
    Tags,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { CopyButton } from '@/components/campaigns/copy-button';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormSheet } from '@/components/platform/form-sheet';
import { ToggleField } from '@/components/platform/toggle-field';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    EmptyState,
    Field,
    PageHeader,
    Panel,
    SelectInput,
    StatusBadge,
    TextArea,
} from '@/design-system';
import { formatDate } from '@/lib/format';
import { priceListMessage, whatsappShareLink } from '@/lib/whatsapp';
import { index as documentsIndex } from '@/routes/documents';
import { destroy, store, update } from '@/routes/price-lists';
import type { Option, PriceListRef } from '@/types/crm';

type PriceList = PriceListRef & {
    notes: string | null;
    showBooked: boolean;
    units: number;
    brochures: number;
    views: number;
    lastViewedAt: string | null;
};

type Props = {
    lists: PriceList[];
    projects: Option[];
    brochureCategory: string;
    company: string | null;
    can: { manage: boolean };
};

/** Price lists to send buyers: always today's units and prices. */
export default function PriceListsIndex({
    lists,
    projects,
    brochureCategory,
    can,
}: Props) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<PriceList | null>(null);
    const [removing, setRemoving] = useState<PriceList | null>(null);
    const [busy, setBusy] = useState(false);
    const open = adding || editing !== null;

    return (
        <>
            <Head title="Price lists" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Price lists"
                    description="Links to send buyers on WhatsApp. They always show the units available today at today's prices, with your brochures."
                    actions={
                        can.manage && (
                            <Button onClick={() => setAdding(true)}>
                                <Plus />
                                New price list
                            </Button>
                        )
                    }
                />

                {lists.length === 0 ? (
                    <Panel>
                        <EmptyState
                            icon={Tags}
                            title="No price lists yet"
                            description={
                                can.manage
                                    ? 'Make one for a project, or for every listing, and send its link to buyers.'
                                    : 'A manager can make one for you to send buyers.'
                            }
                            action={
                                can.manage && (
                                    <Button onClick={() => setAdding(true)}>
                                        <Plus />
                                        New price list
                                    </Button>
                                )
                            }
                        />
                    </Panel>
                ) : (
                    <div className="grid gap-4 lg:grid-cols-2">
                        {lists.map((l) => (
                            <Panel key={l.id}>
                                <div className="flex flex-col gap-3 p-4">
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="flex items-center gap-2 font-medium text-ink">
                                                <span className="truncate">
                                                    {l.title}
                                                </span>
                                                {!l.isActive && (
                                                    <StatusBadge tone="neutral">
                                                        Off
                                                    </StatusBadge>
                                                )}
                                            </p>
                                            <p className="text-[13px] text-ink-muted">
                                                {l.project?.name ??
                                                    'Every listing'}
                                                {', '}
                                                {l.units === 1
                                                    ? '1 unit available'
                                                    : `${l.units} units available`}
                                                {', '}
                                                {l.brochures === 1
                                                    ? '1 brochure'
                                                    : `${l.brochures} brochures`}
                                            </p>
                                            <p className="text-[13px] text-ink-muted">
                                                {l.views === 0
                                                    ? 'Not opened yet'
                                                    : `Opened ${l.views} ${l.views === 1 ? 'time' : 'times'}${l.lastViewedAt ? `, last on ${formatDate(l.lastViewedAt)}` : ''}`}
                                            </p>
                                        </div>
                                        {can.manage && (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-8 text-ink-muted"
                                                        aria-label={`More for ${l.title}`}
                                                    >
                                                        <MoreHorizontal />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent
                                                    align="end"
                                                    className="min-w-40"
                                                >
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            setEditing(l)
                                                        }
                                                    >
                                                        <Pencil />
                                                        Edit
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        className="text-coral-ink"
                                                        onSelect={() =>
                                                            setRemoving(l)
                                                        }
                                                    >
                                                        <Trash2 />
                                                        Remove
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        )}
                                    </div>
                                    {l.notes && (
                                        <p className="rounded-md bg-surface-sunken px-3 py-2 text-[13px] text-ink">
                                            {l.notes}
                                        </p>
                                    )}
                                    {l.isActive && (
                                        <div className="flex flex-wrap gap-2">
                                            <Button size="sm" asChild>
                                                <a
                                                    href={whatsappShareLink(
                                                        priceListMessage(
                                                            null,
                                                            l.title,
                                                            l.url,
                                                        ),
                                                    )}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <Send />
                                                    Send on WhatsApp
                                                </a>
                                            </Button>
                                            <CopyButton
                                                text={l.url}
                                                label="Copy link"
                                            />
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <a
                                                    href={l.url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <ExternalLink />
                                                    Open
                                                </a>
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            </Panel>
                        ))}
                    </div>
                )}

                <p className="text-[13px] text-ink-muted">
                    Brochures are the files in{' '}
                    <Link
                        href={documentsIndex({
                            query: { category: brochureCategory },
                        })}
                        className="text-tide-ink hover:underline"
                    >
                        Documents
                    </Link>{' '}
                    kept for the group with the Brochure type. A brochure with a
                    project shows on that project's lists; one without shows on
                    all of them. To send a list to one lead, use Send price list
                    on the lead.
                </p>
            </div>

            {can.manage && (
                <FormSheet
                    open={open}
                    onOpenChange={(next) => {
                        if (!next) {
                            setAdding(false);
                            setEditing(null);
                        }
                    }}
                    title={editing ? `Edit ${editing.title}` : 'New price list'}
                    description="The link stays the same when you change it, so lists already sent stay up to date."
                    form={editing ? update.form(editing.id) : store.form()}
                    submitLabel={
                        editing ? 'Save price list' : 'Make price list'
                    }
                    formKey={editing?.id ?? 'new'}
                >
                    {({ errors }) => (
                        <>
                            <Field
                                label="Title"
                                htmlFor="pl-title"
                                error={errors.title}
                            >
                                <Input
                                    id="pl-title"
                                    name="title"
                                    required
                                    maxLength={120}
                                    defaultValue={editing?.title ?? ''}
                                    placeholder="Palm Grove, phase 2"
                                />
                            </Field>
                            {projects.length > 0 && (
                                <Field
                                    label="Project"
                                    htmlFor="pl-project"
                                    error={errors.project_id}
                                    optional
                                >
                                    <SelectInput
                                        id="pl-project"
                                        name="project_id"
                                        options={projects}
                                        placeholder="Every listing in the group"
                                        defaultValue={
                                            editing?.project
                                                ? String(editing.project.id)
                                                : ''
                                        }
                                    />
                                </Field>
                            )}
                            <Field
                                label="Offer or note at the top"
                                htmlFor="pl-notes"
                                error={errors.notes}
                                optional
                            >
                                <TextArea
                                    id="pl-notes"
                                    name="notes"
                                    rows={3}
                                    maxLength={1000}
                                    defaultValue={editing?.notes ?? ''}
                                    placeholder="Diwali offer: no floor rise till 15 November. Prices exclude GST and stamp duty."
                                />
                            </Field>
                            <ToggleField
                                name="show_booked"
                                label="Show booked and sold units"
                                hint="Listed as taken, without a price, so buyers see what is moving."
                                defaultChecked={editing?.showBooked ?? false}
                            />
                            <ToggleField
                                name="is_active"
                                label="Link works"
                                hint="Switched off, the link shows a not-found page."
                                defaultChecked={editing?.isActive ?? true}
                            />
                        </>
                    )}
                </FormSheet>
            )}

            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(next) => !next && setRemoving(null)}
                title={`Remove ${removing?.title ?? 'price list'}?`}
                description="Links already sent will stop opening. The units and brochures are not touched."
                confirmLabel="Remove"
                processing={busy}
                onConfirm={() => {
                    if (!removing) {
                        return;
                    }

                    router.delete(destroy(removing.id).url, {
                        preserveScroll: true,
                        onStart: () => setBusy(true),
                        onFinish: () => {
                            setBusy(false);
                            setRemoving(null);
                        },
                    });
                }}
            />
        </>
    );
}
