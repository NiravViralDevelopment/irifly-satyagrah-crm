import { Head, Link, router } from '@inertiajs/react';
import { CalendarClock, MoreHorizontal, Plus } from 'lucide-react';
import type { DragEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    cleanFilters,
    LeadFilterBar,
} from '@/components/leads/lead-filter-bar';
import { RatingPill } from '@/components/leads/lead-rating';
import { LeadFormSheet } from '@/components/leads/lead-form-sheet';
import { LeadViewSwitch } from '@/components/leads/lead-view-switch';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Field, OwnerAvatar, PageHeader, Panel } from '@/design-system';
import { moveCard } from '@/lib/board';
import { describeFollowUp, formatBudget, formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import {
    board as leadsBoard,
    index as leadsIndex,
    show as leadShow,
    status as leadStatus,
} from '@/routes/leads';
import type {
    Agent,
    BoardColumn,
    Lead,
    LeadFilters,
    LeadOptions,
    LeadStatusValue,
    Option,
} from '@/types/crm';

type Props = {
    propertyChoices: Option[];
    columns: BoardColumn[];
    filters: LeadFilters;
    team: Agent[];
    options: LeadOptions;
    limit: number;
    can: { create: boolean; manage: boolean };
};

export default function LeadsBoard(props: Props) {
    const { filters, team, options, propertyChoices, can } = props;
    const [columns, setColumns] = useState(props.columns);
    const [received, setReceived] = useState(props.columns);
    const [dragging, setDragging] = useState<Lead | null>(null);
    const [over, setOver] = useState<LeadStatusValue | null>(null);
    const [lostFor, setLostFor] = useState<Lead | null>(null);
    const [reason, setReason] = useState('');
    const [formOpen, setFormOpen] = useState(false);

    // Fresh data from the server replaces the optimistic copy.
    if (received !== props.columns) {
        setReceived(props.columns);
        setColumns(props.columns);
    }

    const total = columns.reduce((n, c) => n + c.count, 0);
    const hasFilters = Object.keys(cleanFilters(filters)).length > 0;

    const apply = (next: LeadFilters) =>
        router.get(leadsBoard().url, cleanFilters({ ...filters, ...next }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });

    const move = (lead: Lead, to: LeadStatusValue, lostReason?: string) => {
        if (lead.status.value === to) {
            return;
        }

        if (to === 'lost' && !lostReason) {
            setReason('');
            setLostFor(lead);

            return;
        }

        const before = columns;
        setColumns(moveCard(columns, lead, to));
        router.patch(
            leadStatus(lead.id).url,
            { status: to, lost_reason: lostReason ?? null },
            {
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    setColumns(before);
                    toast.error(
                        Object.values(errors)[0] ??
                            'The lead could not be moved. Try again.',
                    );
                },
            },
        );
    };

    const onDrop = (e: DragEvent, to: LeadStatusValue) => {
        e.preventDefault();
        setOver(null);

        if (dragging) {
            move(dragging, to);
        }

        setDragging(null);
    };

    return (
        <>
            <Head title="Leads board" />
            <div className="flex w-full flex-col gap-6 p-6">
                <PageHeader
                    title="Leads"
                    count={total}
                    description="Drag a card to another column to change its status."
                    actions={
                        <>
                            <LeadViewSwitch current="board" filters={filters} />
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
                    <LeadFilterBar
                        filters={filters}
                        options={options}
                        team={team}
                        canManage={can.manage}
                        onApply={apply}
                        hasFilters={hasFilters}
                        onClear={() =>
                            router.get(
                                leadsBoard().url,
                                {},
                                { preserveState: true, replace: true },
                            )
                        }
                    />
                </Panel>

                <div
                    className="-mx-6 overflow-x-auto px-6 pb-2"
                    role="list"
                    aria-label="Pipeline stages"
                >
                    <div className="flex min-w-max gap-3">
                        {columns.map((col) => {
                            const isOver =
                                over === col.status.value &&
                                dragging?.status.value !== col.status.value;
                            const converted = col.status.value === 'converted';

                            return (
                                <section
                                    key={col.status.value}
                                    role="listitem"
                                    aria-label={`${col.status.label}, ${col.count} leads`}
                                    onDragOver={(e) => {
                                        if (dragging) {
                                            e.preventDefault();
                                            setOver(col.status.value);
                                        }
                                    }}
                                    onDragLeave={(e) => {
                                        if (
                                            !e.currentTarget.contains(
                                                e.relatedTarget as Node | null,
                                            )
                                        ) {
                                            setOver(null);
                                        }
                                    }}
                                    onDrop={(e) => onDrop(e, col.status.value)}
                                    className={cn(
                                        'flex w-72 shrink-0 flex-col rounded-lg border bg-surface-sunken/60 transition-colors',
                                        isOver
                                            ? 'border-tide bg-tide-soft'
                                            : 'border-line',
                                    )}
                                >
                                    <header className="flex items-baseline justify-between gap-2 px-3 pt-3 pb-2">
                                        <h2
                                            className={cn(
                                                'text-sm font-semibold',
                                                converted
                                                    ? 'text-shoal-ink'
                                                    : 'text-ink',
                                            )}
                                        >
                                            {col.status.label}
                                            <span className="ml-1.5 font-normal text-ink-muted tabular-nums">
                                                {col.count}
                                            </span>
                                        </h2>
                                        {col.budget > 0 && (
                                            <span
                                                className="text-xs text-ink-muted tabular-nums"
                                                title="Total of the top of each lead's budget"
                                            >
                                                {formatINRShort(col.budget)}
                                            </span>
                                        )}
                                    </header>

                                    <ol className="flex max-h-[calc(100vh-17rem)] min-h-24 flex-col gap-2 overflow-y-auto px-2 pb-2">
                                        {col.leads.map((lead) => (
                                            <BoardCard
                                                key={lead.id}
                                                lead={lead}
                                                statuses={options.statuses.map(
                                                    (s) => ({
                                                        value: s.value,
                                                        label: s.label,
                                                    }),
                                                )}
                                                dragging={
                                                    dragging?.id === lead.id
                                                }
                                                onDragStart={() =>
                                                    setDragging(lead)
                                                }
                                                onDragEnd={() => {
                                                    setDragging(null);
                                                    setOver(null);
                                                }}
                                                onMove={(to) => move(lead, to)}
                                            />
                                        ))}
                                        {col.leads.length === 0 && (
                                            <li className="flex flex-1 items-center justify-center rounded-md border border-dashed border-line-strong px-3 py-6 text-center text-[13px] text-ink-muted">
                                                {dragging
                                                    ? `Drop here to move to ${col.status.label.toLowerCase()}`
                                                    : 'No leads at this stage'}
                                            </li>
                                        )}
                                    </ol>

                                    {col.count > col.leads.length && (
                                        <Link
                                            href={`${leadsIndex().url}?${new URLSearchParams(
                                                cleanFilters({
                                                    ...filters,
                                                    status: col.status.value,
                                                }) as Record<string, string>,
                                            ).toString()}`}
                                            className="border-t border-line px-3 py-2 text-[13px] text-tide-ink hover:underline"
                                        >
                                            Showing {col.leads.length} of{' '}
                                            {col.count}. See all in the list
                                        </Link>
                                    )}
                                </section>
                            );
                        })}
                    </div>
                </div>
            </div>

            <LeadFormSheet
                open={formOpen}
                onOpenChange={setFormOpen}
                team={team}
                options={options}
                canAssign={can.manage}
                propertyChoices={propertyChoices}
            />

            <Dialog
                open={lostFor !== null}
                onOpenChange={(open) => !open && setLostFor(null)}
            >
                <DialogContent className="bg-surface sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Mark {lostFor?.name} as lost?</DialogTitle>
                        <DialogDescription>
                            The reason is saved on the lead and helps explain
                            lost business in reports.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        id="lost-form"
                        onSubmit={(e) => {
                            e.preventDefault();

                            if (lostFor && reason.trim()) {
                                move(lostFor, 'lost', reason.trim());
                                setLostFor(null);
                            }
                        }}
                    >
                        <Field label="Reason lost" htmlFor="board-lost-reason">
                            <Input
                                id="board-lost-reason"
                                autoFocus
                                value={reason}
                                maxLength={255}
                                placeholder="For example, bought elsewhere"
                                onChange={(e) => setReason(e.target.value)}
                            />
                        </Field>
                    </form>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setLostFor(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            form="lost-form"
                            disabled={!reason.trim()}
                        >
                            Mark as lost
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function BoardCard({
    lead,
    statuses,
    dragging,
    onDragStart,
    onDragEnd,
    onMove,
}: {
    lead: Lead;
    statuses: { value: LeadStatusValue; label: string }[];
    dragging: boolean;
    onDragStart: () => void;
    onDragEnd: () => void;
    onMove: (to: LeadStatusValue) => void;
}) {
    const closed =
        lead.status.value === 'converted' || lead.status.value === 'lost';
    const followUp = lead.nextFollowUpAt
        ? describeFollowUp(lead.nextFollowUpAt)
        : null;
    const looking = [
        lead.interestedProperty ?? lead.category?.label,
        lead.preferredLocation,
    ]
        .filter(Boolean)
        .join(', ');
    const budget = formatBudget(lead.budgetFrom, lead.budgetTo);

    return (
        <li
            draggable
            onDragStart={(e) => {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(lead.id));
                onDragStart();
            }}
            onDragEnd={onDragEnd}
            className={cn(
                'cursor-grab rounded-md border border-line bg-surface p-3 hover:border-line-strong active:cursor-grabbing',
                dragging && 'opacity-50',
            )}
        >
            <div className="flex items-start justify-between gap-2">
                <span className="flex min-w-0 items-center gap-1.5">
                    <Link
                        href={leadShow(lead.id).url}
                        className="min-w-0 truncate text-sm font-medium text-ink hover:underline"
                    >
                        {lead.name}
                    </Link>
                    <RatingPill rating={lead.rating} />
                </span>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <button
                            type="button"
                            aria-label={`Move ${lead.name}`}
                            className="-mt-1 -mr-1 flex size-7 shrink-0 items-center justify-center rounded-md text-ink-muted hover:bg-surface-sunken hover:text-ink"
                        >
                            <MoreHorizontal className="size-4" />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="min-w-44">
                        <DropdownMenuLabel className="text-xs font-medium text-ink-muted">
                            Move to
                        </DropdownMenuLabel>
                        {statuses
                            .filter((s) => s.value !== lead.status.value)
                            .map((s) => (
                                <DropdownMenuItem
                                    key={s.value}
                                    onSelect={() => onMove(s.value)}
                                >
                                    {s.label}
                                </DropdownMenuItem>
                            ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
            {looking && (
                <p className="truncate text-[13px] text-ink-muted">{looking}</p>
            )}
            {budget && (
                <p className="mt-0.5 text-[13px] text-ink tabular-nums">
                    {budget}
                </p>
            )}
            <div className="mt-2 flex items-center justify-between gap-2">
                {followUp && !closed ? (
                    <span
                        className={cn(
                            'flex items-center gap-1 text-xs tabular-nums',
                            followUp.overdue
                                ? 'font-medium text-coral-ink'
                                : 'text-ink-muted',
                        )}
                    >
                        <CalendarClock
                            className="size-3.5"
                            aria-hidden="true"
                        />
                        {followUp.text}
                    </span>
                ) : (
                    <span className="text-xs text-ink-muted">
                        {closed ? lead.source.label : 'No follow-up'}
                    </span>
                )}
                {lead.assignee ? (
                    <OwnerAvatar
                        initials={lead.assignee.initials}
                        name={lead.assignee.name}
                        avatar={lead.assignee.avatar}
                    />
                ) : (
                    <span className="text-xs text-ink-muted">Unassigned</span>
                )}
            </div>
        </li>
    );
}

LeadsBoard.layout = {
    breadcrumbs: [
        { title: 'Leads', href: leadsIndex() },
        { title: 'Board', href: leadsBoard() },
    ],
};
