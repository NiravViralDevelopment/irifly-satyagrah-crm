import { formatDate, formatINRShort, formatTime } from '@/lib/format';

/** "+8 on last month", "3 fewer than last month", "Same as last month". */
export function describeChange(
    value: number,
    previous: number,
    previousLabel: string,
    format: 'number' | 'money' = 'number',
): { text: string; direction: 'up' | 'down' | 'same' } {
    const diff = value - previous;

    if (diff === 0) {
        return { text: `Same as ${previousLabel}`, direction: 'same' };
    }

    // Money reads as "₹2.70 Cr less"; a count as "2 fewer".
    const amount =
        format === 'money'
            ? formatINRShort(Math.abs(diff))
            : Math.abs(diff).toLocaleString('en-IN');
    const less = format === 'money' ? 'less' : 'fewer';

    return diff > 0
        ? { text: `${amount} more than ${previousLabel}`, direction: 'up' }
        : {
              text: `${amount} ${less} than ${previousLabel}`,
              direction: 'down',
          };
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
