import { Head, Link, router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    ArrowLeft,
    BadgeIndianRupee,
    Copy,
    FileUp,
    ImageMinus,
    ImagePlus,
    MessageCircle,
    MessageSquarePlus,
    Pencil,
    PencilLine,
    Sparkles,
    StickyNote,
    Trash2,
    TrendingUp,
    UserRoundCheck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ActivityComposer } from '@/components/activity/activity-composer';
import { ActivityTimeline } from '@/components/activity/activity-timeline';
import { DetailList } from '@/components/activity/detail-list';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { InquiryList } from '@/components/inquiries/inquiry-list';
import { PhotoGallery } from '@/components/properties/photo-gallery';
import { PropertyFormSheet } from '@/components/properties/property-form-sheet';
import { RenameDialog } from '@/components/properties/rename-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { OwnerAvatar, Panel, SelectInput, StatusBadge } from '@/design-system';
import { useClipboard } from '@/hooks/use-clipboard';
import { describePrice, describeProperty, lowerFirst } from '@/lib/customer';
import { formatDate, formatINR, formatPhoneIN } from '@/lib/format';
import {
    describeFloor,
    describeListingArea,
    describeListingPrice,
    shareText,
} from '@/lib/property';
import { show as customerShow } from '@/routes/customers';
import { index as inquiriesIndex } from '@/routes/inquiries';
import { show as leadShow } from '@/routes/leads';
import {
    destroy,
    index as propertiesIndex,
    status as propertyStatus,
} from '@/routes/properties';
import { store as storeActivity } from '@/routes/properties/activities';
import type {
    Agent,
    CustomerMatch,
    Inquiry,
    Lead,
    Option,
    PropertyActivity,
    PropertyActivityType,
    PropertyDetail,
    PropertyImage,
    PropertyOptions,
    RecordDocuments,
    RecordTasks,
} from '@/types/crm';
import { RecordDocumentsPanel } from '@/components/documents/record-documents';
import { RecordTasksPanel } from '@/components/tasks/record-tasks';

type Props = {
    inquiries: Inquiry[];
    property: PropertyDetail;
    images: PropertyImage[];
    activities: PropertyActivity[];
    matches: CustomerMatch[];
    leads: Lead[];
    tasks: RecordTasks;
    documents: RecordDocuments;
    team: Agent[];
    owners: Option[];
    /** Customers who can take this listing. */
    customers: Option[];
    options: PropertyOptions;
    maxPhotos: number;
    can: { update: boolean; delete: boolean; assign: boolean };
};

const activityIcons: Record<PropertyActivityType, LucideIcon> = {
    created: Sparkles,
    imported: FileUp,
    updated: Pencil,
    status_changed: TrendingUp,
    price_changed: BadgeIndianRupee,
    assigned: UserRoundCheck,
    photos_added: ImagePlus,
    photo_removed: ImageMinus,
    note: StickyNote,
};

export default function PropertyShow({
    property,
    inquiries,
    images,
    activities,
    matches,
    leads,
    tasks,
    documents,
    team,
    owners,
    customers,
    options,
    maxPhotos,
    can,
}: Props) {
    const p = property;
    const [editOpen, setEditOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [renameOpen, setRenameOpen] = useState(false);
    const isUnit = Boolean(p.project || p.unitNumber);
    const [, copy] = useClipboard();

    const details: { label: string; value: ReactNode }[] = [
        {
            label: 'Type',
            value: `${p.propertyType.label}, ${p.category.label.toLowerCase()}`,
        },
        { label: 'Area', value: describeListingArea(p) },
        { label: 'Bedrooms', value: p.bedrooms ? `${p.bedrooms} BHK` : null },
        { label: 'Bathrooms', value: p.bathrooms },
        { label: 'Furnishing', value: p.furnishing?.label },
        {
            label: 'Parking',
            value:
                p.parking === null
                    ? null
                    : p.parking === 1
                      ? '1 space'
                      : `${p.parking} spaces`,
        },
        { label: 'Floor', value: describeFloor(p.floor, p.totalFloors) },
        { label: 'Facing', value: p.facing?.label },
        { label: 'Possession', value: p.possession?.label },
        {
            label: 'Available',
            value: p.availableFrom
                ? `From ${formatDate(`${p.availableFrom}T12:00:00Z`)}`
                : null,
        },
        {
            label: 'RERA number',
            value: p.reraNumber && (
                <span className="tabular-nums">{p.reraNumber}</span>
            ),
        },
        {
            label: 'Address',
            value: [p.address, p.projectName, p.locality, p.city, p.pincode]
                .filter(Boolean)
                .join(', '),
        },
        {
            label: 'Owner',
            value: p.owner && (
                <Link
                    href={customerShow(p.owner.id)}
                    className="text-tide-ink hover:underline"
                >
                    {p.owner.name}
                    <span className="text-ink-muted">
                        , {p.owner.type.toLowerCase()}
                    </span>
                </Link>
            ),
        },
        {
            label: p.dealCustomer?.label ?? 'Customer',
            value: p.dealCustomer && (
                <Link
                    href={customerShow(p.dealCustomer.id)}
                    className="text-tide-ink hover:underline"
                >
                    {p.dealCustomer.name}
                    <span className="text-ink-muted">
                        , {p.dealCustomer.type.toLowerCase()}
                    </span>
                </Link>
            ),
        },
        { label: 'Listing agent', value: p.assignee?.name ?? 'Unassigned' },
        {
            label: 'Added',
            value: `${formatDate(p.createdAt)}${p.creator ? ` by ${p.creator.name}` : ''}`,
        },
    ];

    const copyDetails = async () => {
        if (await copy(shareText(p))) {
            toast.success(
                'Listing details copied. Paste them into WhatsApp or email.',
            );
        } else {
            toast.error('Copying is not allowed in this browser.');
        }
    };

    return (
        <>
            <Head title={`${p.reference} ${p.name}`} />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <div className="flex flex-col gap-3">
                    <Link
                        href={propertiesIndex()}
                        className="inline-flex w-fit items-center gap-1.5 text-sm text-ink-muted hover:text-ink"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Properties
                    </Link>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="min-w-0">
                            {isUnit && (
                                <div className="mb-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <p className="flex items-baseline gap-2">
                                        <span className="text-sm text-ink-muted">
                                            Unit
                                        </span>
                                        <span className="text-[28px] leading-8 font-semibold tracking-tight text-ink tabular-nums">
                                            {p.unitNumber ?? 'No number yet'}
                                        </span>
                                    </p>
                                    {can.update && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => setRenameOpen(true)}
                                        >
                                            <PencilLine />
                                            {p.unitNumber
                                                ? 'Change number'
                                                : 'Add a number'}
                                        </Button>
                                    )}
                                </div>
                            )}
                            <div className="flex flex-wrap items-center gap-3">
                                <h1 className="text-xl leading-7 font-semibold tracking-[-0.005em] text-ink">
                                    {p.name}
                                </h1>
                                {can.update && !isUnit && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="size-7"
                                        aria-label="Rename listing"
                                        title="Rename listing"
                                        onClick={() => setRenameOpen(true)}
                                    >
                                        <PencilLine />
                                    </Button>
                                )}
                                <StatusBadge tone={p.status.tone}>
                                    {p.status.label}
                                </StatusBadge>
                            </div>
                            <p className="mt-1 text-sm text-ink-muted">
                                <span className="tabular-nums">
                                    {p.reference}
                                </span>
                                , {p.listingType.label.toLowerCase()},{' '}
                                {[p.projectName, p.locality, p.city]
                                    .filter(Boolean)
                                    .join(', ')}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" asChild>
                                <Link
                                    href={`${inquiriesIndex().url}?new=1&listing=${p.id}`}
                                >
                                    <MessageSquarePlus />
                                    Record inquiry
                                </Link>
                            </Button>
                            <Button variant="outline" onClick={copyDetails}>
                                <Copy />
                                Copy details
                            </Button>
                            {can.update && (
                                <Button onClick={() => setEditOpen(true)}>
                                    <Pencil />
                                    Edit listing
                                </Button>
                            )}
                            {can.delete && (
                                <Button
                                    variant="outline"
                                    size="icon"
                                    aria-label="Delete listing"
                                    className="text-coral-ink"
                                    onClick={() => setDeleteOpen(true)}
                                >
                                    <Trash2 />
                                </Button>
                            )}
                        </div>
                    </div>
                </div>

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <PhotoGallery
                            propertyId={p.id}
                            images={images}
                            canEdit={can.update}
                            maxPhotos={maxPhotos}
                        />

                        {p.description && (
                            <Panel
                                title="Description"
                                bodyClassName="px-4 py-3"
                            >
                                <p className="text-sm whitespace-pre-line text-ink">
                                    {p.description}
                                </p>
                            </Panel>
                        )}

                        <Panel
                            title={
                                <>
                                    Matching customers
                                    <span className="ml-2 font-normal text-ink-muted tabular-nums">
                                        {matches.length}
                                    </span>
                                </>
                            }
                        >
                            {p.status.value !== 'available' ? (
                                <p className="px-4 py-4 text-sm text-ink-muted">
                                    Only available listings are matched with
                                    customers.
                                </p>
                            ) : matches.length === 0 ? (
                                <p className="px-4 py-4 text-sm text-ink-muted">
                                    No open customer requirement fits this
                                    listing yet. Customers who want to{' '}
                                    {p.listingType.value === 'sell'
                                        ? 'buy'
                                        : 'rent'}{' '}
                                    a {p.propertyType.label.toLowerCase()} in{' '}
                                    {p.locality} within this price will appear
                                    here.
                                </p>
                            ) : (
                                <ul className="divide-y divide-line">
                                    {matches.map((m) => (
                                        <MatchRow
                                            key={m.customer.id}
                                            match={m}
                                            property={p}
                                        />
                                    ))}
                                </ul>
                            )}
                        </Panel>

                        <Panel title="Activity">
                            <ActivityComposer
                                url={storeActivity(p.id).url}
                                allowCalls={false}
                            />
                            <ActivityTimeline
                                items={activities}
                                icons={activityIcons}
                                highlight={(a, i) =>
                                    i === 0 &&
                                    a.type === 'status_changed' &&
                                    (p.status.value === 'sold' ||
                                        p.status.value === 'rented')
                                }
                            />
                        </Panel>
                    </div>

                    <div className="flex flex-col gap-6">
                        <Panel bodyClassName="px-4 py-4">
                            <p className="text-xs font-medium text-ink-muted">
                                {options.listingTypes.find(
                                    (l) => l.value === p.listingType.value,
                                )?.priceLabel ?? 'Price'}
                            </p>
                            <p
                                className="mt-0.5 text-[28px] leading-[34px] font-semibold tracking-[-0.01em] text-ink tabular-nums"
                                title={formatINR(p.price)}
                            >
                                {describeListingPrice(p)}
                            </p>
                            <p className="mt-1 text-[13px] text-ink-muted tabular-nums">
                                {formatINR(p.price)}
                                {p.priceNegotiable ? ', negotiable' : ', fixed'}
                                {p.deposit
                                    ? `. Deposit ${formatINR(p.deposit)}`
                                    : ''}
                            </p>
                            {can.update && (
                                <StatusControl
                                    property={p}
                                    options={options}
                                    customers={customers}
                                />
                            )}
                        </Panel>
                        <RecordTasksPanel
                            related={{
                                kind: 'property',
                                id: p.id,
                                name: p.name,
                                mobile: null,
                                label: `Listing ${p.reference}`,
                            }}
                            tasks={tasks}
                            team={team}
                            canAssign={can.assign}
                            canAdd={can.update}
                        />
                        <RecordDocumentsPanel
                            record={{
                                kind: 'property',
                                id: p.id,
                                name: p.name,
                                mobile: null,
                                label: `Listing ${p.reference}`,
                            }}
                            documents={documents}
                            canAdd={can.update}
                        />

                        <Panel title="Details">
                            <DetailList items={details} />
                        </Panel>

                        <InquiryList
                            inquiries={inquiries}
                            empty="No inquiries about this listing yet."
                        />
                        <Panel title="Leads">
                            {leads.length === 0 ? (
                                <p className="px-4 py-4 text-sm text-ink-muted">
                                    No leads have asked about this listing.
                                    Choose it as the interested property on a
                                    lead to link them.
                                </p>
                            ) : (
                                <ul className="divide-y divide-line">
                                    {leads.map((l) => (
                                        <li key={l.id}>
                                            <Link
                                                href={leadShow(l.id)}
                                                className="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-surface-sunken/60"
                                            >
                                                <span className="min-w-0">
                                                    <span className="block truncate text-sm font-medium text-ink">
                                                        {l.name}
                                                    </span>
                                                    <span className="block text-[13px] text-ink-muted tabular-nums">
                                                        {formatPhoneIN(
                                                            l.mobile,
                                                        )}
                                                    </span>
                                                </span>
                                                <StatusBadge
                                                    tone={l.status.tone}
                                                >
                                                    {l.status.label}
                                                </StatusBadge>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>
                    </div>
                </div>
            </div>

            {can.update && (
                <PropertyFormSheet
                    open={editOpen}
                    onOpenChange={setEditOpen}
                    property={p}
                    team={team}
                    owners={owners}
                    options={options}
                    canAssign={can.assign}
                />
            )}
            {renameOpen && (
                <RenameDialog property={p} onOpenChange={setRenameOpen} />
            )}
            <ConfirmDialog
                open={deleteOpen}
                onOpenChange={setDeleteOpen}
                title={`Delete ${p.reference}?`}
                description="The listing disappears from lists and matches. Leads that asked about it keep their notes."
                confirmLabel="Delete listing"
                onConfirm={() => router.delete(destroy(p.id).url)}
            />
        </>
    );
}

const DEAL_STATUSES = ['booked', 'sold', 'rented'];

function StatusControl({
    property,
    options,
    customers,
}: {
    property: PropertyDetail;
    options: PropertyOptions;
    customers: Option[];
}) {
    const [value, setValue] = useState<string>(property.status.value);
    const [customer, setCustomer] = useState<string>(
        property.dealCustomer ? String(property.dealCustomer.id) : '',
    );
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const needsCustomer = DEAL_STATUSES.includes(value);
    const unchanged =
        value === property.status.value &&
        (!needsCustomer ||
            customer === String(property.dealCustomer?.id ?? ''));
    const customerLabel =
        value === 'booked'
            ? 'Booked by'
            : value === 'rented'
              ? 'Rented to'
              : 'Sold to';

    return (
        <div className="mt-4 flex flex-col gap-2 border-t border-line pt-4">
            <label
                htmlFor="property-status-select"
                className="text-xs font-medium text-ink-muted"
            >
                Status
            </label>
            <SelectInput
                id="property-status-select"
                options={options.statuses}
                value={value}
                onChange={(e) => setValue(e.target.value)}
            />
            {needsCustomer && (
                <>
                    <label
                        htmlFor="property-deal-customer"
                        className="text-xs font-medium text-ink-muted"
                    >
                        {customerLabel}
                    </label>
                    <SelectInput
                        id="property-deal-customer"
                        options={customers}
                        placeholder="Choose a customer…"
                        value={customer}
                        onChange={(e) => {
                            setCustomer(e.target.value);
                            setError(null);
                        }}
                    />
                    {customers.length === 0 && (
                        <p className="text-[13px] text-ink-muted">
                            No customers yet. Add the customer first, then come
                            back here.
                        </p>
                    )}
                    {error && (
                        <p role="alert" className="text-[13px] text-coral-ink">
                            {error}
                        </p>
                    )}
                </>
            )}
            {value !== property.status.value && (
                <Input
                    aria-label="Note about the change"
                    placeholder={
                        value === 'booked'
                            ? 'For example, token of ₹1,00,000 received'
                            : 'Note (optional)'
                    }
                    value={note}
                    maxLength={1000}
                    onChange={(e) => setNote(e.target.value)}
                />
            )}
            <Button
                variant="outline"
                disabled={busy || unchanged}
                onClick={() => {
                    if (needsCustomer && !customer) {
                        setError('Choose the customer for this listing.');

                        return;
                    }

                    setBusy(true);
                    router.patch(
                        propertyStatus(property.id).url,
                        {
                            status: value,
                            note: note || null,
                            customer_id: needsCustomer
                                ? Number(customer)
                                : null,
                        },
                        {
                            preserveScroll: true,
                            onSuccess: () => setNote(''),
                            onError: (errs) =>
                                setError(
                                    errs.customer_id ?? errs.status ?? null,
                                ),
                            onFinish: () => setBusy(false),
                        },
                    );
                }}
            >
                Update status
            </Button>
        </div>
    );
}

function MatchRow({
    match,
    property,
}: {
    match: CustomerMatch;
    property: PropertyDetail;
}) {
    const { customer, requirement, reasons } = match;
    const firstName = customer.name.split(' ')[0];
    const message = shareText(
        property,
        `Hi ${firstName}, this listing fits what you are looking for:`,
    );
    const price = describePrice(requirement);

    return (
        <li className="flex flex-wrap items-start justify-between gap-3 px-4 py-3">
            <div className="min-w-0">
                <Link
                    href={customerShow(customer.id)}
                    className="font-medium text-ink hover:underline"
                >
                    {customer.name}
                </Link>
                <span className="text-[13px] text-ink-muted">
                    , {customer.type.toLowerCase()}
                </span>
                <p className="text-[13px] text-ink-muted">
                    {requirement.intent.label}:{' '}
                    {lowerFirst(describeProperty(requirement))}
                    {price && `, ${price}`}
                    {requirement.locations && `, ${requirement.locations}`}
                </p>
                <ul
                    className="mt-1.5 flex flex-wrap gap-1.5"
                    aria-label="Why it matches"
                >
                    {reasons.map((r) => (
                        <li
                            key={r}
                            className="rounded-sm bg-surface-sunken px-1.5 py-0.5 text-xs text-ink"
                        >
                            {r}
                        </li>
                    ))}
                </ul>
            </div>
            <div className="flex items-center gap-2">
                {customer.assignee && (
                    <OwnerAvatar
                        initials={customer.assignee.initials}
                        name={customer.assignee.name}
                        avatar={customer.assignee.avatar}
                    />
                )}
                <Button size="sm" variant="outline" asChild>
                    <a
                        href={`https://wa.me/${customer.mobile.replace(/\D/g, '')}?text=${encodeURIComponent(message)}`}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <MessageCircle />
                        Send on WhatsApp
                    </a>
                </Button>
            </div>
        </li>
    );
}

PropertyShow.layout = {
    breadcrumbs: [{ title: 'Properties', href: propertiesIndex() }],
};
