const MONTHS = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

/** "2026-12" -> "December 2026"; "all" -> "All time". */
export function monthLabel(month: string): string {
    if (month === 'all') {
        return 'All time';
    }

    const [y, m] = month.split('-').map(Number);

    return `${MONTHS[m - 1]} ${y}`;
}

/** "2026-01" moved by -1 -> "2025-12". */
export function shiftMonth(month: string, by: number): string {
    const [y, m] = month.split('-').map(Number);
    const index = y * 12 + (m - 1) + by;

    return `${Math.floor(index / 12)}-${String((index % 12) + 1).padStart(2, '0')}`;
}

/** "Up 12% on November", "Down 30% on November", or null when there is nothing to compare. */
export function compareMonths(
    current: number,
    previous: number,
    previousLabel: string,
): string | null {
    if (previous === 0) {
        return null;
    }

    const change = Math.round(((current - previous) / previous) * 100);

    if (change === 0) {
        return `Same as ${previousLabel}`;
    }

    return `${change > 0 ? 'Up' : 'Down'} ${Math.abs(change)}% on ${previousLabel}`;
}
