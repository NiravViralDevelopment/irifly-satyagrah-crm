/** Share of a target reached, rounded; null when there is no target to measure. */
export function achievement(achieved: number, target: number): number | null {
    if (target <= 0) {
        return null;
    }

    return Math.round((achieved / target) * 100);
}

/**
 * How a sales person is doing against target, for the colour and the words.
 * Thresholds hold whatever the period: it is a share of the target.
 */
export function standing(
    percent: number | null,
): 'none' | 'behind' | 'close' | 'met' {
    if (percent === null) {
        return 'none';
    }

    if (percent >= 100) {
        return 'met';
    }

    return percent >= 75 ? 'close' : 'behind';
}

/** "Jan" from "2026-01", for the chart's axis. */
export function monthShort(month: string): string {
    const [y, m] = month.split('-').map(Number);

    return new Date(y, m - 1, 1).toLocaleDateString('en-IN', {
        month: 'short',
    });
}

/** "January 2026" from "2026-01", for headings. */
export function monthLong(month: string): string {
    const [y, m] = month.split('-').map(Number);

    return new Date(y, m - 1, 1).toLocaleDateString('en-IN', {
        month: 'long',
        year: 'numeric',
    });
}
