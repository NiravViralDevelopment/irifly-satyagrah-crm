import { Link } from '@inertiajs/react';
import { CalendarClock, ListChecks } from 'lucide-react';
import { subjectHref, typeWord } from '@/components/follow-ups/follow-up-row';
import { Panel, StatusBadge } from '@/design-system';
import { describeFollowUp } from '@/lib/format';
import { describeDue } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { index as followUpsIndex } from '@/routes/followups';
import { index as tasksIndex } from '@/routes/tasks';
import type { DashboardProps } from '@/types/crm';

function countLine(overdue: number, today: number, noun: string): string {
    if (overdue === 0 && today === 0) {
        return `No ${noun} due today`;
    }

    const parts = [];

    if (overdue > 0) {
        parts.push(`${overdue} overdue`);
    }

    if (today > 0) {
        parts.push(`${today} due today`);
    }

    return parts.join(', ');
}

/** The signed-in person's follow-ups and tasks for today, overdue ones first. */
export function TodayPanel({ today }: { today: DashboardProps['today'] }) {
    const { followUps, tasks } = today;

    if (!followUps && !tasks) {
        return null;
    }

    return (
        <Panel title="Your day" bodyClassName="p-0">
            <div
                className={cn(
                    'grid grid-cols-1 divide-y divide-line [&>*]:min-w-0',
                    followUps &&
                        tasks &&
                        'md:grid-cols-2 md:divide-x md:divide-y-0',
                )}
            >
                {followUps && (
                    <section
                        aria-labelledby="today-followups"
                        className="flex flex-col"
                    >
                        <header className="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5 px-4 pt-3 pb-2">
                            <h3
                                id="today-followups"
                                className="text-sm font-semibold text-ink"
                            >
                                Follow-ups
                            </h3>
                            <span
                                className={cn(
                                    'text-xs',
                                    followUps.overdue > 0
                                        ? 'font-medium text-coral-ink'
                                        : 'text-ink-muted',
                                )}
                            >
                                {countLine(
                                    followUps.overdue,
                                    followUps.today,
                                    'follow-ups',
                                )}
                            </span>
                        </header>
                        {followUps.items.length === 0 ? (
                            <p className="flex items-center gap-2 px-4 pb-4 text-sm text-ink-muted">
                                <CalendarClock
                                    className="size-4"
                                    aria-hidden="true"
                                />
                                Nothing waiting. Plan the next calls from
                                Follow-ups.
                            </p>
                        ) : (
                            <ul className="divide-y divide-line">
                                {followUps.items.map((f) => {
                                    const when = describeFollowUp(f.dueAt);

                                    return (
                                        <li
                                            key={f.id}
                                            className="flex gap-3 px-4 py-2.5"
                                        >
                                            <span
                                                className={cn(
                                                    'w-24 shrink-0 text-xs tabular-nums',
                                                    when.overdue
                                                        ? 'font-medium text-coral-ink'
                                                        : 'text-ink-muted',
                                                )}
                                            >
                                                {when.text}
                                            </span>
                                            <span className="min-w-0 text-sm">
                                                <span className="text-ink-muted capitalize">
                                                    {typeWord(f.type)}{' '}
                                                </span>
                                                {f.subject ? (
                                                    <Link
                                                        href={subjectHref(
                                                            f.subject,
                                                        )}
                                                        className="font-medium text-ink hover:underline"
                                                    >
                                                        {f.subject.name}
                                                    </Link>
                                                ) : (
                                                    <span className="text-ink-muted">
                                                        (deleted)
                                                    </span>
                                                )}
                                                {f.notes && (
                                                    <span className="block truncate text-xs text-ink-muted">
                                                        {f.notes}
                                                    </span>
                                                )}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                        <Link
                            href={followUpsIndex()}
                            className="mt-auto border-t border-line px-4 py-2.5 text-sm font-medium text-tide-ink hover:underline"
                        >
                            Open follow-ups
                        </Link>
                    </section>
                )}
                {tasks && (
                    <section
                        aria-labelledby="today-tasks"
                        className="flex flex-col"
                    >
                        <header className="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5 px-4 pt-3 pb-2">
                            <h3
                                id="today-tasks"
                                className="text-sm font-semibold text-ink"
                            >
                                Tasks
                            </h3>
                            <span
                                className={cn(
                                    'text-xs',
                                    tasks.overdue > 0
                                        ? 'font-medium text-coral-ink'
                                        : 'text-ink-muted',
                                )}
                            >
                                {countLine(tasks.overdue, tasks.today, 'tasks')}
                            </span>
                        </header>
                        {tasks.items.length === 0 ? (
                            <p className="flex items-center gap-2 px-4 pb-4 text-sm text-ink-muted">
                                <ListChecks
                                    className="size-4"
                                    aria-hidden="true"
                                />
                                No tasks due. Add one from Tasks.
                            </p>
                        ) : (
                            <ul className="divide-y divide-line">
                                {tasks.items.map((t) => (
                                    <li
                                        key={t.id}
                                        className="flex items-start gap-3 px-4 py-2.5"
                                    >
                                        <span
                                            className={cn(
                                                'w-24 shrink-0 text-xs',
                                                t.overdue
                                                    ? 'font-medium text-coral-ink'
                                                    : 'text-ink-muted',
                                            )}
                                        >
                                            {t.overdue
                                                ? 'Overdue'
                                                : (describeDue(t) ?? '')}
                                        </span>
                                        <span className="min-w-0 flex-1 text-sm text-ink">
                                            {t.title}
                                            {t.related && (
                                                <span className="block truncate text-xs text-ink-muted">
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
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Link
                            href={tasksIndex()}
                            className="mt-auto border-t border-line px-4 py-2.5 text-sm font-medium text-tide-ink hover:underline"
                        >
                            Open tasks
                        </Link>
                    </section>
                )}
            </div>
        </Panel>
    );
}
