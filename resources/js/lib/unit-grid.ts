/** A unit on the grid (app/Http/Controllers/Properties/UnitGridController.php). Price in paise. */
export type GridUnit = {
    id: number;
    number: string;
    block: string | null;
    name: string;
    reference: string;
    type: string;
    bedrooms: number | null;
    floor: number | null;
    area: string | null;
    facing: string | null;
    price: number;
    status: string;
    customer: string | null;
    sale: { id: number; reference: string } | null;
};

export type UnitRow = { floor: number | null; units: GridUnit[] };

export type UnitGroup = {
    key: string;
    title: string;
    units: GridUnit[];
    /** Rows by floor, top floor first, when most units have a floor; otherwise null. */
    floors: UnitRow[] | null;
};

/** "B" -> "Block B", "T2" -> "Block T2", "VILLA" -> "Villa". */
export function blockTitle(block: string): string {
    return block.length <= 3
        ? `Block ${block}`
        : block.charAt(0) + block.slice(1).toLowerCase();
}

/**
 * Units grouped by block (from the unit number, "B-101" is block B), or by
 * type when numbers carry no block. Each group is laid out floor by floor
 * when at least 60% of its units have a floor.
 */
export function groupUnits(units: GridUnit[]): UnitGroup[] {
    const groups = new Map<string, UnitGroup>();

    for (const unit of units) {
        const key = unit.block ? `block:${unit.block}` : `type:${unit.type}`;
        const title = unit.block ? blockTitle(unit.block) : unit.type;
        const group = groups.get(key) ?? {
            key,
            title,
            units: [],
            floors: null,
        };
        group.units.push(unit);
        groups.set(key, group);
    }

    return [...groups.values()].map((group) => {
        const withFloor = group.units.filter((u) => u.floor !== null).length;

        if (withFloor === 0 || withFloor / group.units.length < 0.6) {
            return group;
        }

        const rows = new Map<number | null, GridUnit[]>();

        for (const unit of group.units) {
            rows.set(unit.floor, [...(rows.get(unit.floor) ?? []), unit]);
        }

        const floors = [...rows.entries()]
            .map(([floor, list]) => ({ floor, units: list }))
            .sort((a, b) =>
                a.floor === null
                    ? 1
                    : b.floor === null
                      ? -1
                      : b.floor - a.floor,
            );

        return { ...group, floors };
    });
}

/** "Ground floor", "1st floor", "12th floor", "Floor not set". */
export function floorLabel(floor: number | null): string {
    if (floor === null) {
        return 'Floor not set';
    }

    if (floor === 0) {
        return 'Ground floor';
    }

    if (floor < 0) {
        return `Basement ${Math.abs(floor)}`;
    }

    const tens = floor % 100;
    const suffix =
        tens >= 11 && tens <= 13
            ? 'th'
            : (({ 1: 'st', 2: 'nd', 3: 'rd' } as Record<number, string>)[
                  floor % 10
              ] ?? 'th');

    return `${floor}${suffix} floor`;
}

/** Search by unit number, name or the customer who took it. */
export function matchesUnit(unit: GridUnit, term: string): boolean {
    const t = term.trim().toLowerCase();

    if (t === '') {
        return true;
    }

    return [unit.number, unit.name, unit.reference, unit.customer ?? '']
        .join(' ')
        .toLowerCase()
        .includes(t);
}
