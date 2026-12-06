import { formatDate, formatTime } from '@/lib/format';

/** "+8 on last month", "3 fewer than last month", "Same as last month". */
export function describeChange(
    value: number,
    previous: number,
    previousLabel: string,
): { text: string; direction: 'up' | 'down' | 'same' } {
    const diff = value - previous;

    if (diff === 0) {
        return { text: `Same as ${previousLabel}`, direction: 'same' };
    }

    return diff > 0
        ? { text: `${diff} more than ${previousLabel}`, direction: 'up' }
        : { text: `${-diff} fewer than ${previousLabel}`, direction: 'down' };
}

/** "4:10 pm" today, "Yesterday", or "03 Dec". */
export function whenText(iso: string, now: Date = new Date()): string {
    const day = (d: Date) =>
        d.toLocaleDateString('en-CA', { timeZone: 'Asia/Kolkata' });
    const at = new Date(iso);

    if (day(at) === day(now)) {
        return formatTime(iso);
    }

    if (day(at) === day(new Date(now.getTime() - 86_400_000))) {
        return 'Yesterday';
    }

    return formatDate(iso).slice(0, 6);
}
