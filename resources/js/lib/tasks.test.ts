import { describe, expect, it } from 'vitest';
import { describeDue, dueParts, quickDates, sectionTasks } from '@/lib/tasks';
import type { Task } from '@/types/crm';

// 11:30 am in India on Saturday 5 December 2026.
const now = new Date('2026-12-05T06:00:00Z');

const task = (id: number, dueAt: string | null, hasTime = false): Task => ({
    id,
    title: `Task ${id}`,
    description: null,
    priority: { value: 'medium', label: 'Medium', tone: 'neutral' },
    status: { value: 'todo', label: 'To do', tone: 'neutral' },
    dueAt,
    hasTime,
    overdue: false,
    assignee: null,
    creator: null,
    creatorId: null,
    completedAt: null,
    completedBy: null,
    project: null,
    related: null,
    createdAt: '2026-12-01T00:00:00Z',
});

describe('sectionTasks', () => {
    it('sorts tasks into sections in India time', () => {
        const sections = sectionTasks(
            [
                task(1, '2026-12-03T18:29:00Z'), // end of 3 Dec in India
                task(2, '2026-12-05T05:00:00Z', true), // 10:30 am today, already past
                task(3, '2026-12-05T18:29:00Z'), // end of today
                task(4, '2026-12-06T18:29:00Z'), // tomorrow
                task(5, '2026-12-09T18:29:00Z'), // in 4 days
                task(6, '2027-01-15T18:29:00Z'),
                task(7, null),
            ],
            now,
        );

        expect(sections.map((s) => [s.key, s.tasks.map((t) => t.id)])).toEqual([
            ['overdue', [1, 2]],
            ['today', [3]],
            ['tomorrow', [4]],
            ['week', [5]],
            ['later', [6]],
            ['none', [7]],
        ]);
    });
});

describe('describeDue', () => {
    it('words the deadline', () => {
        expect(describeDue(task(1, null), now)).toBe(null);
        expect(describeDue(task(1, '2026-12-05T18:29:00Z'), now)).toBe('Today');
        expect(describeDue(task(1, '2026-12-05T12:00:00Z', true), now)).toBe(
            'Today, 5:30 pm',
        );
        expect(describeDue(task(1, '2026-12-06T18:29:00Z'), now)).toBe(
            'Tomorrow',
        );
        expect(describeDue(task(1, '2026-12-03T18:29:00Z'), now)).toBe(
            'Overdue since 03 Dec',
        );
        expect(describeDue(task(1, '2026-12-05T05:00:00Z', true), now)).toBe(
            'Overdue, was due 10:30 am',
        );
        expect(describeDue(task(1, '2027-01-15T18:29:00Z'), now)).toBe(
            '15 Jan 2027',
        );
    });
});

describe('deadline fields', () => {
    it('splits a deadline into local date and time', () => {
        expect(dueParts(task(1, '2026-12-05T12:00:00Z', true))).toEqual({
            date: '2026-12-05',
            time: '17:30',
        });
        expect(dueParts(task(1, '2026-12-05T18:29:00Z'))).toEqual({
            date: '2026-12-05',
            time: '',
        });
        expect(dueParts(null)).toEqual({ date: '', time: '' });
    });

    it('offers today, tomorrow and next Monday', () => {
        expect(quickDates(now)).toEqual([
            { label: 'Today', value: '2026-12-05' },
            { label: 'Tomorrow', value: '2026-12-06' },
            { label: 'Next week', value: '2026-12-07' },
        ]);
    });
});
