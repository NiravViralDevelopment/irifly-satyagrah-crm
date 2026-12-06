import { Head, Link, router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    ArrowLeft,
    Building2,
    CalendarCheck,
    CalendarClock,
    CheckCheck,
    ClipboardList,
    FileUp,
    Inbox,
    MessageCircle,
    Pencil,
    Phone,
    PhoneCall,
    StickyNote,
    Trash2,
    TrendingUp,
    UserRoundCheck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { ActivityComposer } from '@/components/activity/activity-composer';
import { ActivityTimeline } from '@/components/activity/activity-timeline';
import { DetailList } from '@/components/activity/detail-list';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { InquiryFormSheet } from '@/components/inquiries/inquiry-form-sheet';
import { InquiryList } from '@/components/inquiries/inquiry-list';
import { PropertyCard } from '@/components/properties/property-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Panel, SelectInput, StatusBadge } from '@/design-system';
import { describePrice, describeProperty } from '@/lib/customer';
import { formatDate, formatPhoneIN, formatTime } from '@/lib/format';
import { formatDuration, isLate, waitingFor } from '@/lib/inquiry';
import { describeFacts, describeListingPrice } from '@/lib/property';
import { cn } from '@/lib/utils';
import { show as customerShow } from '@/routes/customers';
import { show as propertyShow } from '@/routes/properties';
import {
    destroy,
    index as inquiriesIndex,
    requirement as saveRequirement,
    status as inquiryStatus,
} from '@/routes/inquiries';
import { store as storeActivity } from '@/routes/inquiries/activities';
import { show as leadShow } from '@/routes/leads';
import type {
    Agent,
    Inquiry,
    InquiryActivity,
    InquiryActivityType,
    InquiryDetail,
    InquiryOptions,
    Option,
    Property,
    PropertyMatch,
    SubjectFollowUps,
} from '@/types/crm';
import { SubjectFollowUpsPanel } from '@/components/follow-ups/subject-follow-ups';

type Props = {
    inquiry: InquiryDetail;
    listing: Property | null;
    matches: PropertyMatch[];
    activities: InquiryActivity[];
    others: Inquiry[];
    followUps: SubjectFollowUps;
    team: Agent[];
    propertyChoices: Option[];
    options: InquiryOptions;
    can: {
        update: boolean;
        delete: boolean;
        assign: boolean;
        viewLead: boolean;
        viewCustomer: boolean;
        saveRequirement: boolean;
    };
};

const activityIcons: Record<InquiryActivityType, LucideIcon> = {
    received: Inbox,
    imported: FileUp,
    updated: Pencil,
    note: StickyNote,
    call: PhoneCall,
    status_changed: TrendingUp,
    assigned: UserRoundCheck,
    requirement_saved: ClipboardList,
    follow_up_scheduled: CalendarClock,
    follow_up_done: CalendarCheck,
};

const at = (iso: string) => `${formatDate(iso)}, ${formatTime(iso)}`;

export default function InquiryShow({
    inquiry,
    listing,
    matches,
    activities,
    others,
    followUps,
    team,
    propertyChoices,
    options,
    can,
}: Props) {
    const i = inquiry;
    const [editOpen, setEditOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [busy, setBusy] = useState(false);

    const firstName = i.name.split(' ')[0];
    const reply = `Hi ${firstName}, thank you for your inquiry${listing ? ` about ${listing.name}` : ''}. `;
    const whatsapp = `https://wa.me/${i.mobile.replace(/\D/g, '')}?text=${encodeURIComponent(reply)}`;
    const waiting = i.status.value === 'new';
    const late = waiting && isLate(i.receivedAt);
    const replySeconds = i.respondedAt
        ? (new Date(i.respondedAt).getTime() -
              new Date(i.receivedAt).getTime()) /
          1000
        : null;

    const markReplied = () => {
        setBusy(true);
        router.patch(
            inquiryStatus(i.id).url,
            { status: 'in_progress' },
            { preserveScroll: true, onFinish: () => setBusy(false) },
        );
    };

    const wish: { label: string; value: ReactNode }[] = i.intent
        ? [
              {
                  label: 'Wants to',
                  value: i.intent.label.replace(
                      /^Wants to (.)/,
                      (_, c: string) => c.toUpperCase(),
                  ),
              },
              { label: 'Property', value: describeProperty(i) },
              {
                  label: 'Budget',
                  value: describePrice({
                      intent: i.intent,
                      budgetFrom: i.budgetFrom,
                      budgetTo: i.budgetTo,
                  }),
              },
              { label: 'Locations', value: i.locations },
          ]
        : [];

    const details: { label: string; value: ReactNode }[] = [
        {
            label: 'Mobile',
            value: (
                <a
                    href={`tel:${i.mobile}`}
                    className="text-tide-ink tabular-nums hover:underline"
                >
                    {formatPhoneIN(i.mobile)}
                </a>
            ),
        },
        {
            label: 'Email',
            value: i.email && (
                <a
                    href={`mailto:${i.email}`}
                    className="break-all text-tide-ink hover:underline"
                >
                    {i.email}
                </a>
            ),
        },
        { label: 'Came in by', value: i.channel.label },
        {
            label: 'Received',
            value: <span className="tabular-nums">{at(i.receivedAt)}</span>,
        },
        {
            label: 'First reply',
            value:
                replySeconds !== null ? (
                    <span className="tabular-nums">
                        after {formatDuration(replySeconds)}
                    </span>
                ) : waiting ? (
                    <span
                        className={cn(
                            'tabular-nums',
                            late && 'font-medium text-coral-ink',
                        )}
                    >
                        Waiting {waitingFor(i.receivedAt)}
                    </span>
                ) : null,
        },
        {
            label: 'Closed',
            value: i.closedAt && (
                <span className="tabular-nums">{at(i.closedAt)}</span>
            ),
        },
        { label: 'Assigned to', value: i.assignee?.name ?? 'Unassigned' },
        { label: 'Recorded by', value: i.creator?.name },
    ];

    return (
        <>
            <Head title={`${i.reference} from ${i.name}`} />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <div className="flex flex-col gap-3">
                    <Link
                        href={inquiriesIndex()}
                        className="inline-flex w-fit items-center gap-1.5 text-sm text-ink-muted hover:text-ink"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Inquiries
                    </Link>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-3">
                                <h1 className="text-xl leading-7 font-semibold tracking-[-0.005em] text-ink">
                                    {i.name}
                                </h1>
                                <StatusBadge tone={i.status.tone}>
                                    {i.status.label}
                                </StatusBadge>
                            </div>
                            <p className="mt-1 text-sm text-ink-muted">
                                <span className="tabular-nums">
                                    {i.reference}
                                </span>
                                , {i.channel.label.toLowerCase()}, received{' '}
                                <span className="tabular-nums">
                                    {at(i.receivedAt)}
                                </span>
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" asChild>
                                <a href={`tel:${i.mobile}`}>
                                    <Phone />
                                    Call
                                </a>
                            </Button>
                            <Button variant="outline" asChild>
                                <a
                                    href={whatsapp}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <MessageCircle />
                                    Reply on WhatsApp
                                </a>
                            </Button>
                            {can.update && (
                                <Button
                                    variant="outline"
                                    onClick={() => setEditOpen(true)}
                                >
                                    <Pencil />
                                    Edit
                                </Button>
                            )}
                            {can.delete && (
                                <Button
                                    variant="outline"
                                    size="icon"
                                    aria-label="Delete inquiry"
                                    className="text-coral-ink"
                                    onClick={() => setDeleteOpen(true)}
                                >
                                    <Trash2 />
                                </Button>
                            )}
                        </div>
                    </div>
                </div>

                {waiting && can.update && (
                    <div
                        className={cn(
                            'flex flex-wrap items-center justify-between gap-3 rounded-lg border px-4 py-3 text-sm',
                            late
                                ? 'border-coral/40 bg-coral-soft text-coral-ink'
                                : 'border-amber/40 bg-amber-soft text-amber-ink',
                        )}
                    >
                        <p>
                            Waiting for a reply for{' '}
                            <span className="font-medium">
                                {waitingFor(i.receivedAt)}
                            </span>
                            . Call or message {firstName}, then mark it as
                            replied. Logging a call does this for you.
                        </p>
                        <Button size="sm" disabled={busy} onClick={markReplied}>
                            <CheckCheck />
                            Mark as replied
                        </Button>
                    </div>
                )}

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Panel
                            title="The inquiry"
                            bodyClassName="flex flex-col gap-4 px-4 py-4"
                        >
                            {i.message ? (
                                <blockquote className="border-l-2 border-line-strong pl-3 text-sm whitespace-pre-line text-ink">
                                    {i.message}
                                </blockquote>
                            ) : (
                                <p className="text-sm text-ink-muted">
                                    No message was recorded.
                                </p>
                            )}
                            {listing && (
                                <div>
                                    <p className="mb-2 text-xs font-medium text-ink-muted">
                                        About this listing
                                    </p>
                                    <Link
                                        href={propertyShow(listing.id)}
                                        className="flex items-center gap-3 rounded-md border border-line p-2 hover:border-line-strong"
                                    >
                                        <span className="flex h-14 w-20 shrink-0 items-center justify-center overflow-hidden rounded-sm bg-surface-sunken">
                                            {listing.cover ? (
                                                <img
                                                    src={listing.cover.thumbUrl}
                                                    alt=""
                                                    className="size-full object-cover"
                                                />
                                            ) : (
                                                <Building2
                                                    className="size-5 text-ink-muted"
                                                    aria-hidden="true"
                                                />
                                            )}
                                        </span>
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-sm font-medium text-ink">
                                                {listing.name}
                                            </span>
                                            <span className="block truncate text-[13px] text-ink-muted">
                                                {describeListingPrice(listing)},{' '}
                                                {describeFacts(listing)},{' '}
                                                {listing.locality}
                                            </span>
                                        </span>
                                        <StatusBadge tone={listing.status.tone}>
                                            {listing.status.label}
                                        </StatusBadge>
                                    </Link>
                                </div>
                            )}
                            {wish.length > 0 && (
                                <div>
                                    <p className="mb-1 text-xs font-medium text-ink-muted">
                                        What they are looking for
                                    </p>
                                    <div className="-mx-4 border-t border-line">
                                        <DetailList items={wish} />
                                    </div>
                                    {can.saveRequirement && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            className="mt-3"
                                            onClick={() =>
                                                router.post(
                                                    saveRequirement(i.id).url,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <ClipboardList />
                                            Save to {i.customer?.name}&rsquo;s
                                            requirements
                                        </Button>
                                    )}
                                </div>
                            )}
                        </Panel>

                        {i.intent &&
                            i.intent.value !== 'sell' &&
                            i.intent.value !== 'rent_out' && (
                                <Panel
                                    title={
                                        <>
                                            Listings that fit
                                            <span className="ml-2 font-normal text-ink-muted tabular-nums">
                                                {matches.length}
                                            </span>
                                        </>
                                    }
                                    bodyClassName="p-4"
                                >
                                    {matches.length === 0 ? (
                                        <p className="text-sm text-ink-muted">
                                            No available listing fits what they
                                            asked for yet.
                                        </p>
                                    ) : (
                                        <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                            {matches.map((p) => (
                                                <li
                                                    key={p.id}
                                                    className="flex [&>article]:w-full"
                                                >
                                                    <PropertyCard
                                                        property={p}
                                                        compact
                                                        footer={
                                                            <p className="text-xs text-ink-muted">
                                                                {p.reasons.join(
                                                                    ', ',
                                                                )}
                                                            </p>
                                                        }
                                                    />
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </Panel>
                            )}

                        <Panel title="Activity">
                            {can.update && (
                                <ActivityComposer
                                    url={storeActivity(i.id).url}
                                />
                            )}
                            <ActivityTimeline
                                items={activities}
                                icons={activityIcons}
                            />
                        </Panel>
                    </div>

                    <div className="flex flex-col gap-6">
                        <SubjectFollowUpsPanel
                            subject={{
                                kind: 'inquiry',
                                id: i.id,
                                name: i.name,
                                mobile: i.mobile,
                                label: `Inquiry ${i.reference}`,
                            }}
                            followUps={followUps}
                            team={team}
                            canAssign={can.assign}
                            canSchedule={can.update}
                        />
                        {can.update && (
                            <StatusPanel inquiry={i} options={options} />
                        )}

                        <Panel
                            title="In your records"
                            bodyClassName="flex flex-col gap-2 px-4 py-3 text-sm"
                        >
                            {i.customer ? (
                                <p>
                                    Customer:{' '}
                                    {can.viewCustomer ? (
                                        <Link
                                            href={customerShow(i.customer.id)}
                                            className="font-medium text-tide-ink hover:underline"
                                        >
                                            {i.customer.name}
                                        </Link>
                                    ) : (
                                        <span className="font-medium text-ink">
                                            {i.customer.name}
                                        </span>
                                    )}
                                    <span className="text-ink-muted">
                                        , {i.customer.type.toLowerCase()}
                                    </span>
                                </p>
                            ) : null}
                            {i.lead ? (
                                <p className="flex flex-wrap items-center gap-2">
                                    Lead:{' '}
                                    {can.viewLead ? (
                                        <Link
                                            href={leadShow(i.lead.id)}
                                            className="font-medium text-tide-ink hover:underline"
                                        >
                                            {i.lead.name}
                                        </Link>
                                    ) : (
                                        <span className="font-medium text-ink">
                                            {i.lead.name}
                                        </span>
                                    )}
                                    <StatusBadge tone={i.lead.status.tone}>
                                        {i.lead.status.label}
                                    </StatusBadge>
                                </p>
                            ) : null}
                            {!i.customer && !i.lead && (
                                <p className="text-ink-muted">
                                    Not linked to a customer or lead.
                                </p>
                            )}
                        </Panel>

                        <Panel title="Details">
                            <DetailList items={details} />
                        </Panel>

                        {others.length > 0 && (
                            <InquiryList
                                title="Earlier inquiries from this number"
                                inquiries={others}
                                empty=""
                            />
                        )}
                    </div>
                </div>
            </div>

            {can.update && (
                <InquiryFormSheet
                    open={editOpen}
                    onOpenChange={setEditOpen}
                    inquiry={i}
                    team={team}
                    options={options}
                    propertyChoices={propertyChoices}
                    canAssign={can.assign}
                />
            )}
            <ConfirmDialog
                open={deleteOpen}
                onOpenChange={setDeleteOpen}
                title={`Delete ${i.reference}?`}
                description="The inquiry disappears from lists and reply-time figures. Its lead or customer stays."
                confirmLabel="Delete inquiry"
                onConfirm={() => router.delete(destroy(i.id).url)}
            />
        </>
    );
}

function StatusPanel({
    inquiry,
    options,
}: {
    inquiry: InquiryDetail;
    options: InquiryOptions;
}) {
    const [value, setValue] = useState<string>(inquiry.status.value);
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);

    return (
        <Panel title="Status" bodyClassName="flex flex-col gap-2 px-4 py-3">
            <SelectInput
                aria-label="Status"
                options={options.statuses}
                value={value}
                onChange={(e) => setValue(e.target.value)}
            />
            {value !== inquiry.status.value && (
                <Input
                    aria-label="Note about the change"
                    placeholder={
                        value === 'resolved'
                            ? 'For example, site visit booked for Sunday'
                            : 'Note (optional)'
                    }
                    value={note}
                    maxLength={1000}
                    onChange={(e) => setNote(e.target.value)}
                />
            )}
            <Button
                variant="outline"
                disabled={busy || value === inquiry.status.value}
                onClick={() => {
                    setBusy(true);
                    router.patch(
                        inquiryStatus(inquiry.id).url,
                        { status: value, note: note || null },
                        {
                            preserveScroll: true,
                            onSuccess: () => setNote(''),
                            onFinish: () => setBusy(false),
                        },
                    );
                }}
            >
                Update status
            </Button>
        </Panel>
    );
}

InquiryShow.layout = {
    breadcrumbs: [{ title: 'Inquiries', href: inquiriesIndex() }],
};
