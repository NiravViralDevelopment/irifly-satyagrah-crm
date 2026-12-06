/**
 * Grouping and wording for tasks, worked out in the group's time zone.
 */
import { formatDate, formatDateNumeric, formatTime } from '@/lib/format';
import type { Task } from '@/types/crm';

export type TaskSection = {
    key: 'overdue' | 'today' | 'tomorrow' | 'week' | 'later' | 'none';
    title: string;
    tasks: Task[];
};

const DAY = 86_400_000;

/** Whole days from today to the task's day, in the zone: 0 today, 1 tomorrow, -2 two days ago. */
export function daysFromToday(
    iso: string,
    now: Date = new Date(),
    timeZone = 'Asia/Kolkata',
): number {
    const key = (d: Date) => {
        const [dd, mm, yyyy] = formatDateNumeric(d, timeZone)
            .split('/')
            .map(Number);

        return Date.UTC(yyyy, mm - 1, dd);
    };

    return Math.round((key(new Date(iso)) - key(now)) / DAY);
}

/** Open tasks in the order to do them, under Overdue, Today, Tomorrow, This week, Later and No date. */
export function sectionTasks(
    tasks: Task[],
    now: Date = new Date(),
    timeZone = 'Asia/Kolkata',
): TaskSection[] {
    const sections: TaskSection[] = [
        { key: 'overdue', title: 'Overdue', tasks: [] },
        { key: 'today', title: 'Today', tasks: [] },
        { key: 'tomorrow', title: 'Tomorrow', tasks: [] },
        { key: 'week', title: 'Next 7 days', tasks: [] },
        { key: 'later', title: 'Later', tasks: [] },
        { key: 'none', title: 'No date', tasks: [] },
    ];
    const by = Object.fromEntries(sections.map((s) => [s.key, s])) as Record<
        TaskSection['key'],
        TaskSection
    >;

    for (const task of tasks) {
        if (task.dueAt === null) {
            by.none.tasks.push(task);
            continue;
        }

        const days = daysFromToday(task.dueAt, now, timeZone);
        const past = new Date(task.dueAt).getTime() < now.getTime();

        if (past) {
            by.overdue.tasks.push(task);
        } else if (days === 0) {
            by.today.tasks.push(task);
        } else if (days === 1) {
            by.tomorrow.tasks.push(task);
        } else if (days <= 7) {
            by.week.tasks.push(task);
        } else {
            by.later.tasks.push(task);
        }
    }

    return sections.filter((s) => s.tasks.length > 0);
}

/** "Today, 5:30 pm", "Tomorrow", "Overdue since 03 Dec", "15 Jan 2027". */
export function describeDue(
    task: Pick<Task, 'dueAt' | 'hasTime'>,
    now: Date = new Date(),
    timeZone = 'Asia/Kolkata',
): string | null {
    if (task.dueAt === null) {
        return null;
    }

    const days = daysFromToday(task.dueAt, now, timeZone);
    const time = task.hasTime ? `, ${formatTime(task.dueAt, timeZone)}` : '';

    if (new Date(task.dueAt).getTime() < now.getTime()) {
        return days === 0
            ? `Overdue, was due ${formatTime(task.dueAt, timeZone)}`
            : `Overdue since ${formatDate(task.dueAt, timeZone).slice(0, 6)}`;
    }

    if (days === 0) {
        return `Today${time}`;
    }

    if (days === 1) {
        return `Tomorrow${time}`;
    }

    return `${formatDate(task.dueAt, timeZone)}${time}`;
}

/** Local date and time parts for a task's deadline fields. */
export function dueParts(
    task: Pick<Task, 'dueAt' | 'hasTime'> | null,
    timeZone = 'Asia/Kolkata',
): { date: string; time: string } {
    if (!task?.dueAt) {
        return { date: '', time: '' };
    }

    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(new Date(task.dueAt));
    const get = (type: string) =>
        parts.find((p) => p.type === type)?.value ?? '';

    return {
        date: `${get('year')}-${get('month')}-${get('day')}`,
        time: task.hasTime ? `${get('hour')}:${get('minute')}` : '',
    };
}

/** Quick dates in the zone as yyyy-mm-dd: today, tomorrow and next Monday. */
export function quickDates(
    now: Date = new Date(),
    timeZone = 'Asia/Kolkata',
): { label: string; value: string }[] {
    const [dd, mm, yyyy] = formatDateNumeric(now, timeZone)
        .split('/')
        .map(Number);
    const base = Date.UTC(yyyy, mm - 1, dd);
    const iso = (offset: number) =>
        new Date(base + offset * DAY).toISOString().slice(0, 10);
    const weekday = new Date(base).getUTCDay();
    const toMonday = (8 - weekday) % 7 || 7;

    return [
        { label: 'Today', value: iso(0) },
        { label: 'Tomorrow', value: iso(1) },
        { label: 'Next week', value: iso(toMonday) },
    ];
}
