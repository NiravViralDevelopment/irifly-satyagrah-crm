/**
 * New unit cards are numbered 1, 2, 3 ... after the project's highest plain
 * number. Mirrors app/Support/UnitNumbers.php. Each card's number can then be
 * changed to the builder's own, such as P2324.
 */
export const MAX_UNITS = 1000;

/** "1, 2, 3 … 50", or every number when there are only a few. */
export function previewNumbers(start: number, count: number, show = 3): string {
    if (!Number.isFinite(count) || count < 1) {
        return '';
    }

    const at = (i: number) => String(start + i);

    if (count <= show + 1) {
        return Array.from({ length: count }, (_, i) => at(i)).join(', ');
    }

    return `${Array.from({ length: show }, (_, i) => at(i)).join(', ')} … ${at(count - 1)}`;
}
