import { Head, Link, router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Building2,
    MessageSquareText,
    ArrowLeft,
    CalendarCheck,
    CalendarClock,
    CheckCircle2,
    ClipboardList,
    FileUp,
    Link2,
    MapPin,
    MapPinCheck,
    Mail,
    MessageCircle,
    MoreHorizontal,
    Pencil,
    PhoneCall,
    Plus,
    Sparkles,
    Star,
    StickyNote,
    Trash2,
    UserRoundCheck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { ActivityComposer } from '@/components/activity/activity-composer';
import { ActivityTimeline } from '@/components/activity/activity-timeline';
import { DetailList } from '@/components/activity/detail-list';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { CustomerFormSheet } from '@/components/customers/customer-form-sheet';
import { InquiryList } from '@/components/inquiries/inquiry-list';
import { PropertyCard } from '@/components/properties/property-card';
import { RequirementSheet } from '@/components/customers/requirement-sheet';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Panel, SelectInput, StatusBadge } from '@/design-system';
import {
    describeArea,
    describePrice,
    describeProperty,
    lowerFirst,
} from '@/lib/customer';
import { formatDate, formatPhoneIN } from '@/lib/format';
import { cn } from '@/lib/utils';
import { assign, destroy, index as customersIndex } from '@/routes/customers';
import { store as storeActivity } from '@/routes/customers/activities';
import {
    destroy as destroyRequirement,
    update as updateRequirement,
} from '@/routes/customers/requirements';
import { show as leadShow } from '@/routes/leads';
import { show as propertyShow } from '@/routes/properties';
import type {
    Agent,
    CustomerActivity,
    CustomerActivityType,
    CustomerDetail,
    CustomerOptions,
    Inquiry,
    LinkedLead,
    Property,
    PropertyMatch,
    Requirement,
    SubjectFollowUps,
    SubjectSiteVisits,
    RecordDocuments,
    RecordTasks,
} from '@/types/crm';
import { SubjectFollowUpsPanel } from '@/components/follow-ups/subject-follow-ups';
import { RecordTasksPanel } from '@/components/tasks/record-tasks';
import { RecordDocumentsPanel } from '@/components/documents/record-documents';
import { SubjectVisitsPanel } from '@/components/site-visits/subject-visits';
import { CallButton } from '@/components/calls/call-button';
import { SubjectCallsPanel } from '@/components/calls/subject-calls';
import type { SubjectCalls } from '@/types/calls';

type Props = {
    inquiries: Inquiry[];
    customer: CustomerDetail;
    /** Listings that fit each open requirement, by requirement id. */
    matches: Record<string, PropertyMatch[]>;
    /** Listings this customer owns. */
    properties: Property[];
    /** Listings they booked, bought or rented. */
    deals: Property[];
    requirements: Requirement[];
    activities: CustomerActivity[];
    leads: LinkedLead[];
    followUps: SubjectFollowUps;
    tasks: RecordTasks;
    siteVisits: SubjectSiteVisits;
    calls: SubjectCalls;
    documents: RecordDocuments;
    team: Agent[];
    options: CustomerOptions;
    can: { update: boolean; delete: boolean; assign: boolean };
};

const activityIcons: Record<CustomerActivityType, LucideIcon> = {
    created: Sparkles,
    imported: FileUp,
    converted_from_lead: Sparkles,
    updated: Pencil,
    note: StickyNote,
    call: PhoneCall,
    assigned: UserRoundCheck,
    requirement_added: ClipboardList,
    requirement_updated: ClipboardList,
    requirement_closed: CheckCircle2,
    requirement_removed: Trash2,
    lead_linked: Link2,
    inquiry_received: MessageSquareText,
    follow_up_scheduled: CalendarClock,
    follow_up_done: CalendarCheck,
    property_deal: Building2,
    site_visit_scheduled: MapPin,
    site_visit_done: MapPinCheck,
    call_summary: Sparkles,
    visit_feedback: Star,
};

export default function CustomerShow({
    customer,
    inquiries,
    matches,
    properties,
    deals,
    requirements,
    activities,
    leads,
    followUps,
    tasks,
    siteVisits,
    calls,
    documents,
    team,
    options,
    can,
}: Props) {
    const [editOpen, setEditOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [requirementOpen, setRequirementOpen] = useState(false);
    const [editing, setEditing] = useState<Requirement | null>(null);
    const [removing, setRemoving] = useState<Requirement | null>(null);

    // Arriving from the list's Edit button: open the requirement (or add one) straight away.
    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        const edit = params.get('edit');

        if (!edit || !can.update) {
            return;
        }

        if (edit === 'requirement') {
            const first = requirements.find((r) => r.status.value === 'active');

            if (first) {
                setEditing(first);
            } else {
                setRequirementOpen(true);
            }
        } else if (edit === 'customer') {
            setEditOpen(true);
        }

        window.history.replaceState(null, '', window.location.pathname);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const callSubject = {
        kind: 'customer' as const,
        id: customer.id,
        name: customer.name,
    };
    const whatsapp = `https://wa.me/${customer.mobile.replace(/\D/g, '')}`;
    const open = requirements.filter((r) => r.status.value === 'active');
    const closed = requirements.filter((r) => r.status.value !== 'active');

    const details: { label: string; value: ReactNode }[] = [
        {
            label: 'Mobile',
            value: (
                <CallButton
                    subject={callSubject}
                    mobile={customer.mobile}
                    variant="link"
                >
                    {formatPhoneIN(customer.mobile)}
                </CallButton>
            ),
        },
        {
            label: 'Alternate',
            value: customer.alternateMobile && (
                <CallButton
                    subject={callSubject}
                    mobile={customer.alternateMobile}
                    number="alternate"
                    variant="link"
                >
                    {formatPhoneIN(customer.alternateMobile)}
                </CallButton>
            ),
        },
        {
            label: 'Email',
            value: customer.email && (
                <a
                    href={`mailto:${customer.email}`}
                    className="break-all text-tide-ink hover:underline"
                >
                    {customer.email}
                </a>
            ),
        },
        { label: 'Prefers', value: customer.preferredContact.label },
        {
            label: 'Address',
            value:
                [customer.address, customer.city, customer.pincode]
                    .filter(Boolean)
                    .join(', ') || null,
        },
        { label: 'Occupation', value: customer.occupation },
        { label: 'Organisation', value: customer.organisation },
        {
            label: 'Birthday',
            value: customer.dateOfBirth
                ? formatDate(`${customer.dateOfBirth}T12:00:00Z`)
                : null,
        },
        { label: 'Source', value: customer.source.label },
        {
            label: 'Added',
            value: `${formatDate(customer.createdAt)}${customer.creator ? ` by ${customer.creator.name}` : ''}`,
        },
        {
            label: 'Last contact',
            value: customer.lastContactedAt
                ? formatDate(customer.lastContactedAt)
                : null,
        },
    ];

    const setStatus = (r: Requirement, status: string) =>
        router.patch(
            updateRequirement({ customer: customer.id, requirement: r.id }).url,
            {
                intent: r.intent.value,
                property_category: r.category?.value ?? '',
                property_type: r.propertyType?.value ?? '',
                bedrooms: r.bedrooms ?? '',
                budget_from: r.budgetFrom ? r.budgetFrom / 100 : '',
                budget_to: r.budgetTo ? r.budgetTo / 100 : '',
                area_from: r.areaFrom ?? '',
                area_to: r.areaTo ?? '',
                locations: r.locations ?? '',
                timeline: r.timeline?.value ?? '',
                loan_required:
                    r.loanRequired === null ? '' : r.loanRequired ? '1' : '0',
                notes: r.notes ?? '',
                status,
            },
            { preserveScroll: true },
        );

    const requirementCard = (r: Requirement) => {
        const price = describePrice(r);
        const area = describeArea(r);
        const facts = [
            r.timeline && `Wants to close ${r.timeline.label.toLowerCase()}`,
            r.loanRequired === true && 'Needs a home loan',
            r.loanRequired === false && 'Paying in full',
        ].filter(Boolean) as string[];

        const fits = matches[String(r.id)];

        return (
            <li key={r.id} className="px-4 py-3.5">
                <div className="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="font-medium text-ink">
                                {r.intent.label}:{' '}
                                {lowerFirst(describeProperty(r))}
                            </p>
                            <StatusBadge tone={r.status.tone}>
                                {r.status.label}
                            </StatusBadge>
                        </div>
                        <p className="text-sm text-ink tabular-nums">
                            {[price, area, r.locations]
                                .filter(Boolean)
                                .join(', ') || 'No price, area or location yet'}
                        </p>
                        {facts.length > 0 && (
                            <p className="text-[13px] text-ink-muted">
                                {facts.join('. ')}.
                            </p>
                        )}
                        {r.notes && (
                            <p className="mt-1 text-[13px] whitespace-pre-line text-ink-muted">
                                {r.notes}
                            </p>
                        )}
                    </div>
                    {can.update && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Requirement actions"
                                    className="size-8 shrink-0 self-end text-ink-muted sm:self-start"
                                >
                                    <MoreHorizontal />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="end"
                                className="min-w-48"
                            >
                                <DropdownMenuItem
                                    onSelect={() => setEditing(r)}
                                >
                                    <Pencil />
                                    Edit requirement
                                </DropdownMenuItem>
                                {r.status.value === 'active' ? (
                                    <>
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setStatus(r, 'fulfilled')
                                            }
                                        >
                                            <CheckCircle2 />
                                            Mark as fulfilled
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setStatus(r, 'dropped')
                                            }
                                        >
                                            Mark as dropped
                                        </DropdownMenuItem>
                                    </>
                                ) : (
                                    <DropdownMenuItem
                                        onSelect={() => setStatus(r, 'active')}
                                    >
                                        Reopen
                                    </DropdownMenuItem>
                                )}
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    className="text-coral-ink"
                                    onSelect={() => setRemoving(r)}
                                >
                                    <Trash2 />
                                    Remove
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}
                </div>
                {fits !== undefined && (
                    <div className="mt-3">
                        <p className="mb-2 text-xs font-medium text-ink-muted">
                            {fits.length === 0
                                ? 'No available listing fits this yet.'
                                : `${fits.length} ${fits.length === 1 ? 'listing fits' : 'listings fit'}`}
                        </p>
                        {fits.length > 0 && (
                            <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                {fits.map((p) => (
                                    <li
                                        key={p.id}
                                        className="flex [&>article]:w-full"
                                    >
                                        <PropertyCard
                                            property={p}
                                            compact
                                            footer={
                                                <p className="text-xs text-ink-muted">
                                                    {p.reasons.join(', ')}
                                                </p>
                                            }
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                )}
            </li>
        );
    };

    return (
        <>
            <Head title={customer.name} />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <div className="flex flex-col gap-3">
                    <Link
                        href={customersIndex()}
                        className="inline-flex w-fit items-center gap-1.5 text-sm text-ink-muted hover:text-ink"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Customers
                    </Link>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-3">
                                <h1 className="text-xl leading-7 font-semibold tracking-[-0.005em] text-ink">
                                    {customer.name}
                                </h1>
                                <StatusBadge>{customer.type.label}</StatusBadge>
                            </div>
                            <p className="mt-1 text-sm text-ink-muted">
                                <span className="tabular-nums">
                                    {formatPhoneIN(customer.mobile)}
                                </span>
                                {customer.city && <>, {customer.city}</>}
                                {customer.organisation && (
                                    <>, {customer.organisation}</>
                                )}
                                {customer.assignee && (
                                    <>, with {customer.assignee.name}</>
                                )}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <CallButton
                                subject={callSubject}
                                mobile={customer.mobile}
                            />
                            <Button variant="outline" asChild>
                                <a
                                    href={whatsapp}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <MessageCircle />
                                    WhatsApp
                                </a>
                            </Button>
                            {customer.email && (
                                <Button variant="outline" asChild>
                                    <a href={`mailto:${customer.email}`}>
                                        <Mail />
                                        Email
                                    </a>
                                </Button>
                            )}
                            {can.update && (
                                <Button onClick={() => setEditOpen(true)}>
                                    <Pencil />
                                    Edit customer
                                </Button>
                            )}
                            {can.delete && (
                                <Button
                                    variant="outline"
                                    size="icon"
                                    aria-label="Delete customer"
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
                        <Panel
                            title={
                                <>
                                    Requirements
                                    <span className="ml-2 font-normal text-ink-muted tabular-nums">
                                        {open.length} open
                                    </span>
                                </>
                            }
                            actions={
                                can.update && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setRequirementOpen(true)}
                                    >
                                        <Plus />
                                        Add requirement
                                    </Button>
                                )
                            }
                        >
                            {requirements.length === 0 ? (
                                <p className="px-4 py-6 text-sm text-ink-muted">
                                    No requirements yet. Add what{' '}
                                    {customer.name} wants to buy, rent, sell or
                                    rent out, so you can match properties to
                                    them.
                                </p>
                            ) : (
                                <ul className="divide-y divide-line">
                                    {open.map(requirementCard)}
                                    {closed.length > 0 && (
                                        <li className="bg-surface-sunken/60 px-4 py-1.5 text-xs font-medium text-ink-muted">
                                            Closed
                                        </li>
                                    )}
                                    {closed.map(requirementCard)}
                                </ul>
                            )}
                        </Panel>

                        <SubjectCallsPanel calls={calls} />

                        <Panel title="Activity">
                            {can.update && (
                                <ActivityComposer
                                    url={storeActivity(customer.id).url}
                                />
                            )}
                            <ActivityTimeline
                                items={activities}
                                icons={activityIcons}
                                highlight={(a) =>
                                    a.type === 'requirement_closed' &&
                                    a.title.startsWith('Requirement fulfilled')
                                }
                            />
                        </Panel>
                    </div>

                    <div className="flex flex-col gap-6">
                        <SubjectFollowUpsPanel
                            subject={{
                                kind: 'customer',
                                id: customer.id,
                                name: customer.name,
                                mobile: customer.mobile,
                                label: `Customer, ${customer.type.label.toLowerCase()}`,
                            }}
                            followUps={followUps}
                            team={team}
                            canAssign={can.assign}
                            canSchedule={can.update}
                        />
                        <RecordTasksPanel
                            related={{
                                kind: 'customer',
                                id: customer.id,
                                name: customer.name,
                                mobile: customer.mobile,
                                label: `Customer, ${customer.type.label.toLowerCase()}`,
                            }}
                            tasks={tasks}
                            team={team}
                            canAssign={can.assign}
                            canAdd={can.update}
                        />
                        <SubjectVisitsPanel
                            subject={{
                                kind: 'customer',
                                id: customer.id,
                                name: customer.name,
                                mobile: customer.mobile,
                                label: `Customer, ${customer.type.label.toLowerCase()}`,
                            }}
                            visits={siteVisits}
                            team={team}
                            canSchedule={can.update}
                        />
                        <RecordDocumentsPanel
                            record={{
                                kind: 'customer',
                                id: customer.id,
                                name: customer.name,
                                mobile: customer.mobile,
                                label: `Customer, ${customer.type.label.toLowerCase()}`,
                            }}
                            documents={documents}
                            canAdd={can.update}
                        />
                        {can.assign && (
                            <ManagerPanel customer={customer} team={team} />
                        )}
                        <Panel title="Details">
                            <DetailList items={details} />
                            {customer.notes && (
                                <div className="border-t border-line px-4 py-3">
                                    <p className="text-xs font-medium text-ink-muted">
                                        Notes
                                    </p>
                                    <p className="mt-1 text-sm whitespace-pre-line text-ink">
                                        {customer.notes}
                                    </p>
                                </div>
                            )}
                        </Panel>
                        <InquiryList
                            inquiries={inquiries}
                            empty="No inquiries from this customer yet."
                        />
                        <Panel title="Leads">
                            {leads.length === 0 ? (
                                <p className="px-4 py-4 text-sm text-ink-muted">
                                    No leads are linked. Converting a lead with
                                    this mobile number links it here.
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
                                                        {l.interestedProperty ??
                                                            l.name}
                                                    </span>
                                                    <span className="block text-[13px] text-ink-muted tabular-nums">
                                                        Added{' '}
                                                        {formatDate(
                                                            l.createdAt,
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
                        {deals.length > 0 && (
                            <Panel title="Properties booked, bought or rented">
                                <ul className="divide-y divide-line">
                                    {deals.map((p) => (
                                        <li key={p.id}>
                                            <Link
                                                href={propertyShow(p.id)}
                                                className="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-surface-sunken/60"
                                            >
                                                <span className="min-w-0">
                                                    <span className="block truncate text-sm font-medium text-ink">
                                                        {p.unitNumber
                                                            ? `Unit ${p.unitNumber}, `
                                                            : ''}
                                                        {p.name}
                                                    </span>
                                                    <span className="block text-[13px] text-ink-muted tabular-nums">
                                                        {p.reference},{' '}
                                                        {p.project?.name ??
                                                            p.locality}
                                                    </span>
                                                </span>
                                                <StatusBadge
                                                    tone={p.status.tone}
                                                >
                                                    {p.status.label}
                                                </StatusBadge>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </Panel>
                        )}
                        {properties.length > 0 && (
                            <Panel title="Listings they own">
                                <ul className="divide-y divide-line">
                                    {properties.map((p) => (
                                        <li key={p.id}>
                                            <Link
                                                href={propertyShow(p.id)}
                                                className="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-surface-sunken/60"
                                            >
                                                <span className="min-w-0">
                                                    <span className="block truncate text-sm font-medium text-ink">
                                                        {p.name}
                                                    </span>
                                                    <span className="block text-[13px] text-ink-muted tabular-nums">
                                                        {p.reference},{' '}
                                                        {p.locality}
                                                    </span>
                                                </span>
                                                <StatusBadge
                                                    tone={p.status.tone}
                                                >
                                                    {p.status.label}
                                                </StatusBadge>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </Panel>
                        )}
                    </div>
                </div>
            </div>

            {can.update && (
                <>
                    <CustomerFormSheet
                        open={editOpen}
                        onOpenChange={setEditOpen}
                        customer={customer}
                        team={team}
                        options={options}
                        canAssign={can.assign}
                    />
                    <RequirementSheet
                        key={editing ? `edit-${editing.id}` : 'add'}
                        open={requirementOpen || editing !== null}
                        onOpenChange={(o) => {
                            if (!o) {
                                setRequirementOpen(false);
                                setEditing(null);
                            }
                        }}
                        customerId={customer.id}
                        customerName={customer.name}
                        requirement={editing}
                        defaultIntent={
                            options.defaultIntents[customer.type.value]
                        }
                        options={options}
                    />
                </>
            )}
            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(o) => !o && setRemoving(null)}
                title="Remove this requirement?"
                description="It is removed from the customer. The timeline keeps a note that it existed. To keep it on record, mark it as dropped instead."
                confirmLabel="Remove requirement"
                onConfirm={() =>
                    removing &&
                    router.delete(
                        destroyRequirement({
                            customer: customer.id,
                            requirement: removing.id,
                        }).url,
                        {
                            preserveScroll: true,
                            onSuccess: () => setRemoving(null),
                        },
                    )
                }
            />
            <ConfirmDialog
                open={deleteOpen}
                onOpenChange={setDeleteOpen}
                title={`Delete ${customer.name}?`}
                description="The customer disappears from lists. Linked leads stay. An administrator can restore them from the database if needed."
                confirmLabel="Delete customer"
                onConfirm={() => router.delete(destroy(customer.id).url)}
            />
        </>
    );
}

function ManagerPanel({
    customer,
    team,
}: {
    customer: CustomerDetail;
    team: Agent[];
}) {
    const [busy, setBusy] = useState(false);

    return (
        <Panel title="Relationship manager" bodyClassName="px-4 py-3">
            <SelectInput
                aria-label="Relationship manager"
                options={team.map((a) => ({
                    value: String(a.id),
                    label: a.role ? `${a.name} (${a.role})` : a.name,
                }))}
                placeholder="Unassigned"
                value={customer.assignee ? String(customer.assignee.id) : ''}
                disabled={busy}
                className={cn(busy && 'opacity-60')}
                onChange={(e) => {
                    setBusy(true);
                    router.patch(
                        assign(customer.id).url,
                        {
                            assigned_to: e.target.value
                                ? Number(e.target.value)
                                : null,
                        },
                        {
                            preserveScroll: true,
                            onFinish: () => setBusy(false),
                        },
                    );
                }}
            />
            <p className="mt-2 text-xs text-ink-muted">
                Sales agents see only the customers they manage or added.
            </p>
        </Panel>
    );
}

CustomerShow.layout = {
    breadcrumbs: [{ title: 'Customers', href: customersIndex() }],
};
