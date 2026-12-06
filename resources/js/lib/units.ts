/**
 * Unit numbers for a project, as builders write them. Mirrors
 * app/Support/UnitNumbers.php so the preview shows exactly what is created.
 *  - in a sequence: prefix B, start 1, 3 digits gives B001, B002, B003
 *  - by floor: prefix P, floors 1 to 31, 4 a floor gives P101 ... P3104
 *    (the ground floor, 0, leaves the floor out: prefix G gives G01, G02)
 */
export const MAX_UNITS = 1000;

export type UnitSpec =
    | {
          scheme: 'sequence';
          prefix: string;
          start: number;
          count: number;
          digits: number;
      }
    | {
          scheme: 'floor';
          prefix: string;
          floorFrom: number;
          floorTo: number;
          perFloor: number;
      };

const pad = (n: number, digits: number) =>
    String(n).padStart(Math.max(1, digits), '0');

/** How many units the spec makes. */
export function unitCount(spec: UnitSpec): number {
    if (spec.scheme === 'floor') {
        return spec.floorTo >= spec.floorFrom && spec.perFloor > 0
            ? (spec.floorTo - spec.floorFrom + 1) * spec.perFloor
            : 0;
    }

    return Math.max(0, spec.count);
}

/** The unit number at a position (0 is the first). */
export function unitAt(spec: UnitSpec, index: number): string {
    const prefix = spec.prefix.trim();

    if (spec.scheme === 'floor') {
        const floor = spec.floorFrom + Math.floor(index / spec.perFloor);
        const unit = (index % spec.perFloor) + 1;

        return `${prefix}${floor === 0 ? '' : floor}${pad(unit, 2)}`;
    }

    return `${prefix}${pad(spec.start + index, spec.digits)}`;
}

/** "B001, B002, B003 … B012", or a short list when there are only a few. */
export function previewUnits(spec: UnitSpec, show = 3): string {
    const count = unitCount(spec);

    if (count === 0) {
        return '';
    }

    if (count <= show + 1) {
        return Array.from({ length: count }, (_, i) => unitAt(spec, i)).join(
            ', ',
        );
    }

    const first = Array.from({ length: show }, (_, i) => unitAt(spec, i)).join(
        ', ',
    );

    return `${first} … ${unitAt(spec, count - 1)}`;
}
