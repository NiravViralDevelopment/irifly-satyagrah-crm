import type { Milestone } from '@/types/crm';

/**
 * How far a project's work has got, from its stages. Each stage carries a
 * weight, so a twelve-week slab counts for more than a two-day survey. This
 * mirrors App\Support\SiteProgress on the server.
 */
export function overallProgress(
    milestones: { progress: number; weight: number }[],
): number {
    let weight = 0;
    let done = 0;

    for (const m of milestones) {
        const w = Math.max(0, m.weight);
        weight += w;
        done += w * Math.min(100, Math.max(0, m.progress));
    }

    return weight === 0 ? 0 : Math.round(done / weight);
}

/** Days between two calendar dates, positive when the second is later. */
export function daysBetween(from: string, to: string): number {
    const ms = Date.parse(`${to}T00:00:00`) - Date.parse(`${from}T00:00:00`);

    return Math.round(ms / 86_400_000);
}

/**
 * When a stage is due, in words: "3 days late", "due tomorrow", "in 2 weeks".
 * Returns null when there is no planned end or the stage is finished.
 */
export function dueText(milestone: Milestone, today: string): string | null {
    if (!milestone.plannedEnd || milestone.status.value === 'done') {
        return null;
    }

    const days = daysBetween(today, milestone.plannedEnd);

    if (days < 0) {
        const late = -days;

        return late === 1 ? '1 day late' : `${late} days late`;
    }

    if (days === 0) {
        return 'due today';
    }

    if (days === 1) {
        return 'due tomorrow';
    }

    if (days < 14) {
        return `due in ${days} days`;
    }

    const weeks = Math.round(days / 7);

    return weeks < 9
        ? `due in ${weeks} weeks`
        : `due in ${Math.round(days / 30)} months`;
}

/** The bar colour for a stage, by how it is going. */
export function progressTone(milestone: Milestone): string {
    if (milestone.status.value === 'done') {
        return 'bg-shoal';
    }

    if (milestone.isLate) {
        return 'bg-coral';
    }

    return milestone.status.value === 'on_hold' ? 'bg-amber' : 'bg-tide';
}

/**
 * Quantities travel as whole thousandths of a unit, the way money travels as
 * paise. This mirrors App\Support\Quantity on the server.
 */
export const QUANTITY_SCALE = 1000;

/** 12500 -> "12.5", 250000 -> "250". Trailing zeros are dropped. */
export function formatQuantity(thousandths: number): string {
    const text = (thousandths / QUANTITY_SCALE).toFixed(3);

    return text.replace(/\.?0+$/, '') || '0';
}

/**
 * 12500 with "bags" -> "12.5 bags", and 40000000 -> "40,000 nos". Grouped the
 * Indian way for reading; `formatQuantity` stays ungrouped for form fields.
 */
export function withUnit(thousandths: number, unit: string): string {
    const plain = formatQuantity(thousandths);
    const [whole, fraction] = plain.split('.');
    const grouped = Number(whole).toLocaleString('en-IN');
    const amount = fraction ? `${grouped}.${fraction}` : grouped;

    return unit ? `${amount} ${unit}` : amount;
}

/** "12.5" or "1,250" -> 12500. Anything unreadable gives null. */
export function parseQuantity(input: string): number | null {
    const clean = input.replace(/[^\d.-]/g, '');

    if (clean === '' || !/^-?\d+(\.\d{1,3})?$/.test(clean)) {
        return null;
    }

    return Math.round(Number(clean) * QUANTITY_SCALE);
}

/**
 * The value of an order's lines, in paise. Rates are paise per whole unit and
 * quantities are thousandths, so this mirrors the server's arithmetic exactly.
 */
export function linesTotal(
    lines: { quantity: number; rate: number }[],
): number {
    return lines.reduce(
        (total, line) =>
            total + Math.trunc((line.rate * line.quantity) / QUANTITY_SCALE),
        0,
    );
}

/** How far through a delivery an order is, 0 to 100. */
export function receivedPercent(
    items: { quantity: number; received: number }[],
): number {
    const ordered = items.reduce((sum, i) => sum + i.quantity, 0);

    if (ordered <= 0) {
        return 0;
    }

    const delivered = items.reduce(
        (sum, i) => sum + Math.min(i.received, i.quantity),
        0,
    );

    return Math.round((delivered / ordered) * 100);
}

/** Stock at or below its reorder level needs ordering. */
export function isLowStock(inHand: number, reorderLevel: number): boolean {
    return reorderLevel > 0 && inHand <= reorderLevel;
}
