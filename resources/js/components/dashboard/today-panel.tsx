import { Link } from '@inertiajs/react';
import {
    CalendarCheck2,
    CircleCheckBig,
    Mail,
    MessageCircle,
    Phone,
    SquareCheck,
    Sun,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { CardLink, CountPill, DashCard } from '@/components/dashboard/card';
import { subjectHref, typeWord } from '@/components/follow-ups/follow-up-row';
import { StatusBadge } from '@/design-system';
import { describeFollowUp } from '@/lib/format';
import { describeDue } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { index as followUpsIndex } from '@/routes/followups';
import { index as tasksIndex } from '@/routes/tasks';
import type { DashboardProps } from '@/types/crm';

/** Each way of reaching someone keeps its own colour. */
const typeTint: Record<string, string> = {
    call: 'bg-tide-soft text-tide-ink',
    whatsapp: 'bg-shoal-soft text-shoal-ink',
    meeting: 'bg-iris-soft text-iris-ink',
    email: 'bg-amber-soft text-amber-ink',
};

const typeIcon: Record<string, LucideIcon> = {
    call: Phone,
    whatsapp: MessageCircle,
    meeting: Users,
    email: Mail,
};

/** "5 overdue" and "2 today" pills, or a calm "All clear". */
function Counts({ overdue, today }: { overdue: number; today: number }) {
    if (overdue === 0 && today === 0) {
        return <CountPill tone="good">All clear</CountPill>;
    }

    return (
        <span className="flex flex-wrap gap-1.5">
            {overdue > 0 && (
                <CountPill tone="late">{overdue} overdue</CountPill>
            )}
            {today > 0 && <CountPill tone="today">{today} today</CountPill>}
        </span>
    );
}

/** A soft "nothing waiting" line with a tick. */
function Clear({ children }: { children: string }) {
    return (
        <div className="flex flex-1 flex-col items-center justify-center gap-2 px-5 py-8 text-center">
            <span className="flex size-10 items-center justify-center rounded-full bg-shoal-soft text-shoal-ink">
                <CircleCheckBig className="size-5" aria-hidden="true" />
            </span>
            <p className="max-w-56 text-sm text-ink-muted">{children}</p>
        </div>
    );
}

/** When it is due, as a tinted tag: red when late, amber for today. */
function DueTag({
    text,
    late,
    today,
}: {
    text: string;
    late: boolean;
    today: boolean;
}) {
    return (
        <span
            className={cn(
                'shrink-0 rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                late
                    ? 'bg-coral-soft text-coral-ink'
                    : today
                      ? 'bg-amber-soft text-amber-ink'
                      : 'bg-surface-sunken text-ink-muted',
            )}
        >
            {text}
        </span>
    );
}

/** The signed-in person's follow-ups and tasks for today, overdue ones first. */
export function TodayPanel({ today }: { today: DashboardProps['today'] }) {
    const { followUps, tasks } = today;

    if (!followUps && !tasks) {
        return null;
    }

    return (
        <DashCard
            icon={Sun}
            accent="tide"
            title="Your day"
            caption="Calls and tasks waiting for you, the oldest first."
            bodyClassName="flex-1"
        >
            <div
                className={cn(
                    'grid h-full grid-cols-1 border-t border-line/70 [&>*]:min-w-0',
                    followUps &&
                        tasks &&
                        'divide-y divide-line/70 md:grid-cols-2 md:divide-x md:divide-y-0',
                )}
            >
                {followUps && (
                    <section
                        aria-labelledby="today-followups"
                        className="flex flex-col"
                    >
                        <header className="flex items-center justify-between gap-2 px-5 pt-4 pb-2">
                            <h3
                                id="today-followups"
                                className="flex items-center gap-2 text-sm font-semibold text-ink"
                            >
                                <CalendarCheck2
                                    className="size-4 text-ink-muted"
                                    aria-hidden="true"
                                />
                                Follow-ups
                            </h3>
                            <Counts
                                overdue={followUps.overdue}
                                today={followUps.today}
                            />
                        </header>
                        {followUps.items.length === 0 ? (
                            <Clear>
                                Nothing waiting. Plan your next calls from
                                Follow-ups.
                            </Clear>
                        ) : (
                            <ul className="flex flex-col px-2">
                                {followUps.items.map((f) => {
                                    const when = describeFollowUp(f.dueAt);
                                    const Icon =
                                        typeIcon[f.type.value] ?? Phone;

                                    return (
                                        <li
                                            key={f.id}
                                            className="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-surface-sunken/60"
                                        >
                                            <span
                                                className={cn(
                                                    'flex size-8 shrink-0 items-center justify-center rounded-full',
                                                    typeTint[f.type.value] ??
                                                        'bg-lagoon-soft text-lagoon-ink',
                                                )}
                                                aria-hidden="true"
                                            >
                                                <Icon className="size-4" />
                                            </span>
                                            <span className="min-w-0 flex-1 text-sm">
                                                {f.subject ? (
                                                    <Link
                                                        href={subjectHref(
                                                            f.subject,
                                                        )}
                                                        className="block truncate font-medium text-ink hover:underline"
                                                    >
                                                        {f.subject.name}
                                                    </Link>
                                                ) : (
                                                    <span className="block text-ink-muted">
                                                        (deleted)
                                                    </span>
                                                )}
                                                <span className="block truncate text-[13px] text-ink-muted">
                                                    <span className="capitalize">
                                                        {typeWord(f.type)}
                                                    </span>
                                                    {f.notes && ` · ${f.notes}`}
                                                </span>
                                            </span>
                                            <DueTag
                                                text={when.text.replace(
                                                    ' overdue',
                                                    ' late',
                                                )}
                                                late={when.overdue}
                                                today={when.text.startsWith(
                                                    'Today',
                                                )}
                                            />
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                        <div className="mt-auto px-5 pt-2 pb-4">
                            <CardLink href={followUpsIndex()}>
                                All follow-ups
                            </CardLink>
                        </div>
                    </section>
                )}
                {tasks && (
                    <section
                        aria-labelledby="today-tasks"
                        className="flex flex-col"
                    >
                        <header className="flex items-center justify-between gap-2 px-5 pt-4 pb-2">
                            <h3
                                id="today-tasks"
                                className="flex items-center gap-2 text-sm font-semibold text-ink"
                            >
                                <SquareCheck
                                    className="size-4 text-ink-muted"
                                    aria-hidden="true"
                                />
                                Tasks
                            </h3>
                            <Counts
                                overdue={tasks.overdue}
                                today={tasks.today}
                            />
                        </header>
                        {tasks.items.length === 0 ? (
                            <Clear>
                                No tasks due today. You are all caught up.
                            </Clear>
                        ) : (
                            <ul className="flex flex-col px-2">
                                {tasks.items.map((t) => (
                                    <li
                                        key={t.id}
                                        className="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-surface-sunken/60"
                                    >
                                        <span
                                            className="flex size-8 shrink-0 items-center justify-center rounded-full bg-iris-soft text-iris-ink"
                                            aria-hidden="true"
                                        >
                                            <SquareCheck className="size-4" />
                                        </span>
                                        <span className="min-w-0 flex-1 text-sm">
                                            <span className="block truncate font-medium text-ink">
                                                {t.title}
                                            </span>
                                            {t.related && (
                                                <span className="block truncate text-[13px] text-ink-muted">
                                                    {t.related.name}
                                                </span>
                                            )}
                                        </span>
                                        {(t.priority.value === 'urgent' ||
                                            t.priority.value === 'high') && (
                                            <StatusBadge tone={t.priority.tone}>
                                                {t.priority.label}
                                            </StatusBadge>
                                        )}
                                        <DueTag
                                            text={
                                                t.overdue
                                                    ? 'Late'
                                                    : (describeDue(t) ??
                                                      'Today')
                                            }
                                            late={t.overdue}
                                            today={!t.overdue}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                        <div className="mt-auto px-5 pt-2 pb-4">
                            <CardLink href={tasksIndex()}>All tasks</CardLink>
                        </div>
                    </section>
                )}
            </div>
        </DashCard>
    );
}
