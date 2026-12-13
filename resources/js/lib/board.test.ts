import { describe, expect, it } from 'vitest';
import type { BoardColumn, Lead, StatusOption } from '@/types/crm';
import { moveCard } from './board';

const status = (value: StatusOption['value']): StatusOption => ({
    value,
    label: value,
    tone: 'tide',
});

const lead = (id: number, s: StatusOption, budgetTo: number | null): Lead => ({
    id,
    name: `Lead ${id}`,
    mobile: '+919820041123',
    email: null,
    interestedProperty: null,
    budgetFrom: null,
    budgetTo,
    preferredLocation: null,
    project: null,
    rating: null,
    campaign: null,
    category: null,
    source: { value: 'website', label: 'Website' },
    status: s,
    assignee: null,
    nextFollowUpAt: null,
    createdAt: '2026-12-01T10:00:00Z',
});

const board = (): BoardColumn[] => {
    const fresh = status('new');
    const talking = status('contacted');

    return [
        {
            status: fresh,
            count: 2,
            budget: 300,
            leads: [lead(1, fresh, 100), lead(2, fresh, 200)],
        },
        {
            status: talking,
            count: 1,
            budget: 50,
            leads: [lead(3, talking, 50)],
        },
    ];
};

describe('moveCard', () => {
    it('moves a card to the top of the target column and updates totals', () => {
        const before = board();
        const after = moveCard(before, before[0].leads[1], 'contacted');

        expect(after[0].count).toBe(1);
        expect(after[0].budget).toBe(100);
        expect(after[0].leads.map((l) => l.id)).toEqual([1]);
        expect(after[1].count).toBe(2);
        expect(after[1].budget).toBe(250);
        expect(after[1].leads.map((l) => l.id)).toEqual([2, 3]);
        expect(after[1].leads[0].status.value).toBe('contacted');
    });

    it('leaves the board unchanged for an unknown column', () => {
        const before = board();

        expect(moveCard(before, before[0].leads[0], 'lost')).toBe(before);
    });

    it('does not change the original columns', () => {
        const before = board();
        moveCard(before, before[0].leads[0], 'contacted');

        expect(before[0].leads).toHaveLength(2);
    });
});
