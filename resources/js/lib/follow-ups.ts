/**
 * Quick times for planning a follow-up, worked out in the group's time zone so
 * "Tomorrow, 10 am" means 10 am in India whatever the browser's clock says.
 * Values are what a datetime-local field holds: "2026-12-08T10:00".
 */
import { toDateTimeLocal } from '@/lib/format';

export type QuickTime = { label: string; value: string };

const pad = (n: number) => String(n).padStart(2, '0');

/** Wall-clock time in the zone, held in a Date's UTC fields so arithmetic is plain. */
function wallClock(now: Date, timeZone: string): Date {
    const [date, time] = toDateTimeLocal(now.toISOString(), timeZone).split(
        'T',
    );
    const [y, m, d] = date.split('-').map(Number);
    const [h, min] = time.split(':').map(Number);

    return new Date(Date.UTC(y, m - 1, d, h, min));
}

function format(wall: Date): string {
    return `${wall.getUTCFullYear()}-${pad(wall.getUTCMonth() + 1)}-${pad(wall.getUTCDate())}T${pad(wall.getUTCHours())}:${pad(wall.getUTCMinutes())}`;
}

function atDay(wall: Date, addDays: number, hour: number): Date {
    return new Date(
        Date.UTC(
            wall.getUTCFullYear(),
            wall.getUTCMonth(),
            wall.getUTCDate() + addDays,
            hour,
            0,
        ),
    );
}

export function quickTimes(
    now: Date = new Date(),
    timeZone = 'Asia/Kolkata',
): QuickTime[] {
    const wall = wallClock(now, timeZone);
    const inAnHour = new Date(wall.getTime() + 60 * 60_000);
    inAnHour.setUTCMinutes(Math.ceil(inAnHour.getUTCMinutes() / 15) * 15, 0, 0);

    const times: QuickTime[] = [
        { label: 'In 1 hour', value: format(inAnHour) },
    ];

    if (wall.getUTCHours() < 17) {
        times.push({
            label: 'This evening',
            value: format(atDay(wall, 0, 18)),
        });
    }

    times.push(
        { label: 'Tomorrow morning', value: format(atDay(wall, 1, 10)) },
        { label: 'In 3 days', value: format(atDay(wall, 3, 10)) },
    );

    // Next Monday, or a week from today when today is Sunday.
    const toMonday = (8 - wall.getUTCDay()) % 7 || 7;
    times.push({
        label: 'Next week',
        value: format(atDay(wall, toMonday, 10)),
    });

    return times;
}

/** Outcomes after which another follow-up is usually needed. */
export const NEEDS_ANOTHER = [
    'interested',
    'spoke',
    'call_back',
    'not_reachable',
];
