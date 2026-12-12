import { Head, Link, router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    MessageSquareText,
    ArrowLeft,
    CalendarCheck,
    CalendarClock,
    Contact,
    FileUp,
    MapPin,
    MapPinCheck,
    UserRoundPlus,
    MessageCircle,
    Pencil,
    Phone,
    PhoneCall,
    Sparkles,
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
import { InquiryList } from '@/components/inquiries/inquiry-list';
import { LeadFormSheet } from '@/components/leads/lead-form-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Field,
    OwnerAvatar,
    Panel,
    SelectInput,
    StagePath,
    StatusBadge,
    TextArea,
} from '@/design-system';
import {
    describeFollowUp,
    formatBudget,
    formatDate,
    formatINR,
    formatPhoneIN,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import {
    assign,
    convert,
    destroy,
    followup,
    index as leadsIndex,
    status as leadStatus,
} from '@/routes/leads';
import { show as customerShow } from '@/routes/customers';
import { store as storeActivity } from '@/routes/leads/activities';
import { show as propertyShow } from '@/routes/properties';
import type {
    Activity,
    ActivityType,
    Agent,
    LeadDetail,
    Inquiry,
    LeadOptions,
    Option,
    RecordDocuments,
    RecordTasks,
    SubjectSiteVisits,
} from '@/types/crm';
import { RecordDocumentsPanel } from '@/components/documents/record-documents';
import { SubjectVisitsPanel } from '@/components/site-visits/subject-visits';
import { RecordTasksPanel } from '@/components/tasks/record-tasks';

type Props = {
    inquiries: Inquiry[];
    propertyChoices: Option[];
    lead: LeadDetail;
    activities: Activity[];
    tasks: RecordTasks;
    siteVisits: SubjectSiteVisits;
    documents: RecordDocuments;
    team: Agent[];
    options: LeadOptions;
    can: {
        update: boolean;
        delete: boolean;
        assign: boolean;
        convert: boolean;
    };
};

type Errors = Record<string, string | undefined>;

const activityIcons: Record<ActivityType, LucideIcon> = {
    created: Sparkles,
    imported: FileUp,
    updated: Pencil,
    note: StickyNote,
    call: PhoneCall,
    status_changed: TrendingUp,
    assigned: UserRoundCheck,
    follow_up_scheduled: CalendarClock,
    follow_up_done: CalendarCheck,
    site_visit_scheduled: MapPin,
    site_visit_done: MapPinCheck,
    customer_linked: Contact,
    inquiry_received: MessageSquareText,
    added_from_customer: Contact,
};

const visit = { preserveScroll: true } as const;

export default function LeadShow({
    lead,
    inquiries,
    activities,
    tasks,
    siteVisits,
    documents,
    team,
    options,
    propertyChoices,
    can,
}: Props) {
    const [editOpen, setEditOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [converting, setConverting] = useState(false);
    const canConvert = can.convert && lead.customer === null;
    const subjectRef = {
        kind: 'lead' as const,
        id: lead.id,
        name: lead.name,
        mobile: lead.mobile,
        label: `Lead, ${lead.status.label.toLowerCase()}`,
    };

    const convertToCustomer = () => {
        setConverting(true);
        router.post(
            convert(lead.id).url,
            {},
            { onFinish: () => setConverting(false) },
        );
    };

    const pipeline = options.statuses.filter((s) => s.value !== 'lost');
    const current = pipeline.findIndex((s) => s.value === lead.status.value);
    const whatsapp = `https://wa.me/${lead.mobile.replace(/\D/g, '')}`;

    const details: { label: string; value: ReactNode }[] = [
        {
            label: 'Mobile',
            value: (
                <a
                    href={`tel:${lead.mobile}`}
                    className="text-tide-ink tabular-nums hover:underline"
                >
                    {formatPhoneIN(lead.mobile)}
                </a>
            ),
        },
        {
            label: 'Email',
            value: lead.email ? (
                <a
                    href={`mailto:${lead.email}`}
                    className="break-all text-tide-ink hover:underline"
                >
                    {lead.email}
                </a>
            ) : null,
        },
        {
            label: 'Interested in',
            value: lead.property ? (
                <Link
                    href={propertyShow(lead.property.id)}
                    className="text-tide-ink hover:underline"
                >
                    {lead.property.name}{' '}
                    <span className="text-ink-muted tabular-nums">
                        ({lead.property.reference})
                    </span>
                </Link>
            ) : (
                lead.interestedProperty
            ),
        },
        { label: 'Category', value: lead.category?.label },
        { label: 'Location', value: lead.preferredLocation },
        {
            label: 'Budget',
            value: formatBudget(lead.budgetFrom, lead.budgetTo) && (
                <span
                    className="tabular-nums"
                    title={[lead.budgetFrom, lead.budgetTo]
                        .filter(Boolean)
                        .map((v) => formatINR(v!))
                        .join(' to ')}
                >
                    {formatBudget(lead.budgetFrom, lead.budgetTo)}
                </span>
            ),
        },
        { label: 'Source', value: lead.source.label },
        {
            label: 'Added',
            value: `${formatDate(lead.createdAt)}${lead.creator ? ` by ${lead.creator.name}` : ''}`,
        },
        {
            label: 'Last contact',
            value: lead.lastContactedAt
                ? formatDate(lead.lastContactedAt)
                : null,
        },
    ];

    return (
        <>
            <Head title={lead.name} />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <div className="flex flex-col gap-3">
                    <Link
                        href={leadsIndex()}
                        className="inline-flex w-fit items-center gap-1.5 text-sm text-ink-muted hover:text-ink"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Leads
                    </Link>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-3">
                                <h1 className="text-xl leading-7 font-semibold tracking-[-0.005em] text-ink">
                                    {lead.name}
                                </h1>
                                <StatusBadge tone={lead.status.tone}>
                                    {lead.status.label}
                                </StatusBadge>
                            </div>
                            <p className="mt-1 text-sm text-ink-muted">
                                <span className="tabular-nums">
                                    {formatPhoneIN(lead.mobile)}
                                </span>
                                {lead.interestedProperty && (
                                    <>, {lead.interestedProperty}</>
                                )}
                                {lead.assignee && (
                                    <>, with {lead.assignee.name}</>
                                )}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" asChild>
                                <a href={`tel:${lead.mobile}`}>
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
                                    WhatsApp
                                </a>
                            </Button>
                            {lead.customer && (
                                <Button variant="outline" asChild>
                                    <Link href={customerShow(lead.customer.id)}>
                                        <Contact />
                                        Customer profile
                                    </Link>
                                </Button>
                            )}
                            {canConvert &&
                                lead.status.value !== 'converted' &&
                                lead.status.value !== 'lost' && (
                                    <Button
                                        variant="outline"
                                        disabled={converting}
                                        onClick={convertToCustomer}
                                    >
                                        <UserRoundPlus />
                                        Convert to customer
                                    </Button>
                                )}
                            {can.update && (
                                <Button onClick={() => setEditOpen(true)}>
                                    <Pencil />
                                    Edit lead
                                </Button>
                            )}
                            {can.delete && (
                                <Button
                                    variant="outline"
                                    size="icon"
                                    aria-label="Delete lead"
                                    className="text-coral-ink"
                                    onClick={() => setDeleteOpen(true)}
                                >
                                    <Trash2 />
                                </Button>
                            )}
                        </div>
                    </div>
                </div>

                <Panel bodyClassName="px-4 pt-5 pb-3">
                    <StagePath
                        stages={pipeline.map((s) => ({
                            key: s.value,
                            label: s.label,
                        }))}
                        current={lead.status.value === 'lost' ? -1 : current}
                        won={lead.status.value === 'converted'}
                    />
                    {lead.status.value === 'lost' && (
                        <p className="mt-3 rounded-md bg-surface-sunken px-3 py-2 text-sm text-ink">
                            <span className="font-medium">Lost:</span>{' '}
                            {lead.lostReason ?? 'No reason given'}
                        </p>
                    )}
                    {canConvert && lead.status.value === 'converted' && (
                        <div className="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-md bg-shoal-soft px-3 py-2.5 text-sm text-shoal-ink">
                            <p>
                                This lead is converted. Create a customer
                                profile to keep their details and requirements.
                            </p>
                            <Button
                                size="sm"
                                disabled={converting}
                                onClick={convertToCustomer}
                            >
                                <UserRoundPlus />
                                Create customer profile
                            </Button>
                        </div>
                    )}
                </Panel>

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <Panel title="Activity">
                        {can.update && (
                            <ActivityComposer
                                url={storeActivity(lead.id).url}
                            />
                        )}
                        <ActivityTimeline
                            items={activities}
                            icons={activityIcons}
                            highlight={(a, i) =>
                                a.type === 'status_changed' &&
                                lead.status.value === 'converted' &&
                                i === 0
                            }
                        />
                    </Panel>

                    <div className="flex flex-col gap-6">
                        {can.update && (
                            <StatusPanel lead={lead} options={options} />
                        )}
                        {can.update && <FollowUpPanel lead={lead} />}
                        <RecordTasksPanel
                            related={{
                                kind: 'lead',
                                id: lead.id,
                                name: lead.name,
                                mobile: lead.mobile,
                                label: `Lead, ${lead.status.label.toLowerCase()}`,
                            }}
                            tasks={tasks}
                            team={team}
                            canAssign={can.assign}
                            canAdd={can.update}
                        />
                        <SubjectVisitsPanel
                            subject={subjectRef}
                            visits={siteVisits}
                            team={team}
                            canSchedule={can.update}
                        />
                        <RecordDocumentsPanel
                            record={subjectRef}
                            documents={documents}
                            canAdd={can.update}
                        />
                        {can.assign && <AssignPanel lead={lead} team={team} />}
                        <Panel title="Details">
                            <DetailList items={details} />
                            {lead.notes && (
                                <div className="border-t border-line px-4 py-3">
                                    <p className="text-xs font-medium text-ink-muted">
                                        Notes
                                    </p>
                                    <p className="mt-1 text-sm whitespace-pre-line text-ink">
                                        {lead.notes}
                                    </p>
                                </div>
                            )}
                        </Panel>
                        <InquiryList
                            inquiries={inquiries}
                            empty="No inquiries from this mobile number yet."
                        />
                    </div>
                </div>
            </div>

            {can.update && (
                <LeadFormSheet
                    open={editOpen}
                    onOpenChange={setEditOpen}
                    lead={lead}
                    team={team}
                    options={options}
                    canAssign={can.assign}
                    propertyChoices={propertyChoices}
                />
            )}
            <ConfirmDialog
                open={deleteOpen}
                onOpenChange={setDeleteOpen}
                title={`Delete ${lead.name}?`}
                description="The lead and its activity disappear from lists and reports."
                confirmLabel="Delete lead"
                onConfirm={() => router.delete(destroy(lead.id).url)}
            />
        </>
    );
}

function StatusPanel({
    lead,
    options,
}: {
    lead: LeadDetail;
    options: LeadOptions;
}) {
    const [value, setValue] = useState<string>(lead.status.value);
    const [reason, setReason] = useState('');
    const [errors, setErrors] = useState<Errors>({});
    const [busy, setBusy] = useState(false);

    const save = () => {
        setBusy(true);
        router.patch(
            leadStatus(lead.id).url,
            { status: value, lost_reason: value === 'lost' ? reason : null },
            {
                ...visit,
                onSuccess: () => {
                    setErrors({});
                    setReason('');
                },
                onError: setErrors,
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <Panel title="Status" bodyClassName="flex flex-col gap-3 px-4 py-3">
            <SelectInput
                aria-label="Lead status"
                options={options.statuses}
                value={value}
                onChange={(e) => setValue(e.target.value)}
            />
            {value === 'lost' && value !== lead.status.value && (
                <Field
                    label="Reason lost"
                    htmlFor="status-reason"
                    error={errors.lost_reason}
                >
                    <Input
                        id="status-reason"
                        value={reason}
                        placeholder="Bought elsewhere, budget too low…"
                        onChange={(e) => setReason(e.target.value)}
                    />
                </Field>
            )}
            <Button
                variant="outline"
                disabled={busy || value === lead.status.value}
                onClick={save}
            >
                Update status
            </Button>
        </Panel>
    );
}

function FollowUpPanel({ lead }: { lead: LeadDetail }) {
    const [at, setAt] = useState('');
    const [note, setNote] = useState('');
    const [errors, setErrors] = useState<Errors>({});
    const [busy, setBusy] = useState(false);
    const due = lead.nextFollowUpAt
        ? describeFollowUp(lead.nextFollowUpAt)
        : null;

    const send = (action: 'schedule' | 'done' | 'clear') => {
        setBusy(true);
        router.patch(
            followup(lead.id).url,
            { action, next_follow_up_at: at || null, note: note || null },
            {
                ...visit,
                onSuccess: () => {
                    setAt('');
                    setNote('');
                    setErrors({});
                },
                onError: setErrors,
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <Panel title="Follow-up" bodyClassName="flex flex-col gap-3 px-4 py-3">
            {due ? (
                <div className="flex items-center justify-between gap-2">
                    <p
                        className={cn(
                            'text-sm tabular-nums',
                            due.overdue
                                ? 'font-medium text-coral-ink'
                                : 'text-ink',
                        )}
                    >
                        {due.text}
                    </p>
                    <button
                        type="button"
                        className="text-[13px] text-ink-muted hover:text-ink hover:underline"
                        disabled={busy}
                        onClick={() => send('clear')}
                    >
                        Remove
                    </button>
                </div>
            ) : (
                <p className="text-sm text-ink-muted">
                    No follow-up scheduled.
                </p>
            )}
            <Field
                label={due ? 'Next follow-up after this one' : 'Schedule for'}
                htmlFor="followup-at"
                error={errors.next_follow_up_at}
            >
                <Input
                    id="followup-at"
                    type="datetime-local"
                    value={at}
                    onChange={(e) => setAt(e.target.value)}
                />
            </Field>
            <Field
                label="Note"
                htmlFor="followup-note"
                error={errors.note}
                optional
            >
                <TextArea
                    id="followup-note"
                    rows={2}
                    value={note}
                    onChange={(e) => setNote(e.target.value)}
                    placeholder="What to discuss, or what happened"
                />
            </Field>
            <div className="flex flex-wrap gap-2">
                {due && (
                    <Button disabled={busy} onClick={() => send('done')}>
                        Mark done
                    </Button>
                )}
                <Button
                    variant={due ? 'outline' : 'default'}
                    disabled={busy || !at}
                    onClick={() => send('schedule')}
                >
                    {due ? 'Reschedule' : 'Schedule'}
                </Button>
            </div>
        </Panel>
    );
}

function AssignPanel({ lead, team }: { lead: LeadDetail; team: Agent[] }) {
    const [busy, setBusy] = useState(false);

    return (
        <Panel
            title="Assigned agent"
            bodyClassName="flex items-center gap-3 px-4 py-3"
        >
            {lead.assignee && (
                <OwnerAvatar
                    initials={lead.assignee.initials}
                    name={lead.assignee.name}
                    avatar={lead.assignee.avatar}
                />
            )}
            <SelectInput
                aria-label="Assigned agent"
                wrapperClassName="flex-1"
                options={team.map((a) => ({
                    value: String(a.id),
                    label: a.name,
                }))}
                placeholder="Unassigned"
                value={lead.assignee ? String(lead.assignee.id) : ''}
                disabled={busy}
                onChange={(e) => {
                    setBusy(true);
                    router.patch(
                        assign(lead.id).url,
                        {
                            assigned_to: e.target.value
                                ? Number(e.target.value)
                                : null,
                        },
                        {
                            ...visit,
                            onFinish: () => setBusy(false),
                        },
                    );
                }}
            />
        </Panel>
    );
}

LeadShow.layout = {
    breadcrumbs: [{ title: 'Leads', href: leadsIndex() }],
};
