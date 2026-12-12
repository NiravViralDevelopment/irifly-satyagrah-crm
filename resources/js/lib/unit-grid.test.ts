import { describe, expect, it } from 'vitest';
import type { GridUnit } from './unit-grid';
import { blockTitle, floorLabel, groupUnits, matchesUnit } from './unit-grid';

const unit = (
    id: number,
    number: string,
    over: Partial<GridUnit> = {},
): GridUnit => ({
    id,
    number,
    block: null,
    name: `Flat ${number}`,
    reference: `P-${String(id).padStart(4, '0')}`,
    type: 'Flat',
    bedrooms: 2,
    floor: null,
    area: null,
    facing: null,
    price: 0,
    status: 'available',
    customer: null,
    sale: null,
    ...over,
});

describe('groupUnits', () => {
    it('groups by block and keeps the given order', () => {
        const groups = groupUnits([
            unit(1, 'B-101', { block: 'B' }),
            unit(2, 'P-201', { block: 'P', type: 'Plot' }),
            unit(3, 'B-102', { block: 'B' }),
        ]);

        expect(groups.map((g) => g.title)).toEqual(['Block B', 'Block P']);
        expect(groups[0].units.map((u) => u.number)).toEqual([
            'B-101',
            'B-102',
        ]);
    });

    it('falls back to the unit type when numbers carry no block', () => {
        const groups = groupUnits([
            unit(1, '1'),
            unit(2, '2', { type: 'Villa' }),
        ]);

        expect(groups.map((g) => g.title)).toEqual(['Flat', 'Villa']);
    });

    it('lays out floors top first when most units have one', () => {
        const [group] = groupUnits([
            unit(1, '101', { floor: 1 }),
            unit(2, '201', { floor: 2 }),
            unit(3, '102', { floor: 1 }),
            unit(4, 'X', { floor: null }),
            unit(5, '001', { floor: 0 }),
        ]);

        expect(group.floors?.map((r) => r.floor)).toEqual([2, 1, 0, null]);
        expect(group.floors?.[1].units.map((u) => u.number)).toEqual([
            '101',
            '102',
        ]);
    });

    it('keeps a plain grid when few units have a floor', () => {
        const [group] = groupUnits([
            unit(1, '1', { floor: 3 }),
            unit(2, '2'),
            unit(3, '3'),
        ]);

        expect(group.floors).toBeNull();
    });
});

describe('labels and search', () => {
    it('names floors and blocks', () => {
        expect(floorLabel(0)).toBe('Ground floor');
        expect(floorLabel(1)).toBe('1st floor');
        expect(floorLabel(12)).toBe('12th floor');
        expect(floorLabel(22)).toBe('22nd floor');
        expect(floorLabel(-1)).toBe('Basement 1');
        expect(floorLabel(null)).toBe('Floor not set');
        expect(blockTitle('B')).toBe('Block B');
        expect(blockTitle('VILLA')).toBe('Villa');
    });

    it('finds a unit by number or customer', () => {
        const u = unit(1, 'B-101', { customer: 'Priya Deshpande' });

        expect(matchesUnit(u, 'b-10')).toBe(true);
        expect(matchesUnit(u, 'priya')).toBe(true);
        expect(matchesUnit(u, 'rohan')).toBe(false);
        expect(matchesUnit(u, '  ')).toBe(true);
    });
});
