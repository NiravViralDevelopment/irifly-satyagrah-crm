import { formatDate, formatTime } from '@/lib/format';

const DAY = 24 * 60 * 60 * 1000;

/** Calendar day of an instant in India, as "2026-12-14". */
function dayKey(date: Date, timeZone: string): string {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(date);
}

/**
 * "Today, 11:00 am", "Tomorrow, 4:30 pm", or "Sat 20 Dec, 11:00 am" for a
 * visit further away. Days are counted in the group's time zone.
 */
export function visitWhen(
    iso: string,
    now: Date = new Date(),
    timeZone = 'Asia/Kolkata',
): string {
    const at = new Date(iso);
    const time = formatTime(iso);
    const today = dayKey(now, timeZone);
    const day = dayKey(at, timeZone);

    if (day === today) {
        return `Today, ${time}`;
    }

    if (day === dayKey(new Date(now.getTime() + DAY), timeZone)) {
        return `Tomorrow, ${time}`;
    }

    if (day === dayKey(new Date(now.getTime() - DAY), timeZone)) {
        return `Yesterday, ${time}`;
    }

    return `${formatDate(iso)}, ${time}`;
}

/** "3 visits", "1 visit". */
export function visitsWord(n: number): string {
    return n === 1 ? '1 visit' : `${n} visits`;
}
