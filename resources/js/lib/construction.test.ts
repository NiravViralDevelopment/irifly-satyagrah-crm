import { describe, expect, it } from 'vitest';
import {
    daysBetween,
    dueText,
    formatQuantity,
    isLowStock,
    linesTotal,
    overallProgress,
    parseQuantity,
    progressTone,
    receivedPercent,
    withUnit,
} from './construction';
import type { Milestone } from '@/types/crm';

const stage = (over: Partial<Milestone> = {}): Milestone =>
    ({
        id: 1,
        name: 'Plinth',
        status: { value: 'in_progress', label: 'In progress', tone: 'tide' },
        progress: 40,
        weight: 1,
        plannedEnd: '2026-12-20',
        isLate: false,
        ...over,
    }) as Milestone;

describe('overallProgress', () => {
    it('weighs each stage by its own weight', () => {
        expect(
            overallProgress([
                { progress: 100, weight: 1 },
                { progress: 0, weight: 9 },
            ]),
        ).toBe(10);
    });

    it('is zero when there are no stages', () => {
        expect(overallProgress([])).toBe(0);
    });

    it('ignores progress outside 0 to 100', () => {
        expect(overallProgress([{ progress: 150, weight: 1 }])).toBe(100);
        expect(overallProgress([{ progress: -20, weight: 1 }])).toBe(0);
    });
});

describe('daysBetween', () => {
    it('counts whole days each way', () => {
        expect(daysBetween('2026-12-01', '2026-12-08')).toBe(7);
        expect(daysBetween('2026-12-08', '2026-12-01')).toBe(-7);
    });

    it('is not thrown off by a month end', () => {
        expect(daysBetween('2026-11-28', '2026-12-02')).toBe(4);
    });
});

describe('dueText', () => {
    it('says how late a stage is', () => {
        expect(dueText(stage({ plannedEnd: '2026-12-05' }), '2026-12-08')).toBe(
            '3 days late',
        );
        expect(dueText(stage({ plannedEnd: '2026-12-07' }), '2026-12-08')).toBe(
            '1 day late',
        );
    });

    it('reads the near future plainly', () => {
        expect(dueText(stage({ plannedEnd: '2026-12-08' }), '2026-12-08')).toBe(
            'due today',
        );
        expect(dueText(stage({ plannedEnd: '2026-12-09' }), '2026-12-08')).toBe(
            'due tomorrow',
        );
        expect(dueText(stage({ plannedEnd: '2026-12-13' }), '2026-12-08')).toBe(
            'due in 5 days',
        );
    });

    it('rounds the far future to weeks or months', () => {
        expect(dueText(stage({ plannedEnd: '2027-01-05' }), '2026-12-08')).toBe(
            'due in 4 weeks',
        );
        expect(dueText(stage({ plannedEnd: '2027-06-08' }), '2026-12-08')).toBe(
            'due in 6 months',
        );
    });

    it('says nothing for a finished stage or one with no date', () => {
        expect(
            dueText(
                stage({
                    status: { value: 'done', label: 'Done', tone: 'shoal' },
                }),
                '2026-12-08',
            ),
        ).toBeNull();
        expect(dueText(stage({ plannedEnd: null }), '2026-12-08')).toBeNull();
    });
});

describe('progressTone', () => {
    it('marks a late stage, a held stage and a finished one differently', () => {
        expect(progressTone(stage({ isLate: true }))).toBe('bg-coral');
        expect(
            progressTone(
                stage({
                    status: {
                        value: 'on_hold',
                        label: 'On hold',
                        tone: 'amber',
                    },
                }),
            ),
        ).toBe('bg-amber');
        expect(
            progressTone(
                stage({
                    status: { value: 'done', label: 'Done', tone: 'shoal' },
                }),
            ),
        ).toBe('bg-shoal');
        expect(progressTone(stage())).toBe('bg-tide');
    });
});

describe('formatQuantity', () => {
    it('drops trailing zeros', () => {
        expect(formatQuantity(12_500)).toBe('12.5');
        expect(formatQuantity(250_000)).toBe('250');
        expect(formatQuantity(0)).toBe('0');
        expect(formatQuantity(1)).toBe('0.001');
        expect(formatQuantity(100_500)).toBe('100.5');
    });
});

describe('parseQuantity', () => {
    it('reads what people type', () => {
        expect(parseQuantity('12.5')).toBe(12_500);
        expect(parseQuantity('1,250')).toBe(1_250_000);
        expect(parseQuantity('250')).toBe(250_000);
    });

    it('refuses what it cannot read', () => {
        expect(parseQuantity('')).toBeNull();
        expect(parseQuantity('a few bags')).toBeNull();
        expect(parseQuantity('12.5555')).toBeNull();
    });
});

describe('withUnit', () => {
    it('puts the unit after the number', () => {
        expect(withUnit(12_500, 'bags')).toBe('12.5 bags');
        expect(withUnit(250_000, '')).toBe('250');
    });
});

describe('linesTotal', () => {
    it('adds the lines up the way the server does', () => {
        // 250 bags at Rs 410, then 2.5 tonnes of steel at Rs 62,000
        expect(
            linesTotal([
                { quantity: 250_000, rate: 410_00 },
                { quantity: 2_500, rate: 62_000_00 },
            ]),
        ).toBe(102_500_00 + 155_000_00);
    });

    it('is zero with no lines', () => {
        expect(linesTotal([])).toBe(0);
    });
});

describe('receivedPercent', () => {
    it('measures delivery against what was ordered', () => {
        expect(
            receivedPercent([
                { quantity: 100_000, received: 100_000 },
                { quantity: 100_000, received: 0 },
            ]),
        ).toBe(50);
    });

    it('does not pass 100 when more arrives than was ordered', () => {
        expect(receivedPercent([{ quantity: 10_000, received: 25_000 }])).toBe(
            100,
        );
    });

    it('is zero for an empty order', () => {
        expect(receivedPercent([])).toBe(0);
    });
});

describe('isLowStock', () => {
    it('warns at the level, not only below it', () => {
        expect(isLowStock(50_000, 50_000)).toBe(true);
        expect(isLowStock(49_999, 50_000)).toBe(true);
        expect(isLowStock(50_001, 50_000)).toBe(false);
    });

    it('says nothing when no level is set', () => {
        expect(isLowStock(0, 0)).toBe(false);
    });
});

describe('withUnit grouping', () => {
    it('groups big quantities the Indian way', () => {
        expect(withUnit(40_000_000, 'nos')).toBe('40,000 nos');
        expect(withUnit(1_00_00_000, 'bricks')).toBe('10,000 bricks');
    });

    it('keeps the fraction out of the grouping', () => {
        expect(withUnit(1_250_500, 'kg')).toBe('1,250.5 kg');
    });

    it('groups a negative quantity too', () => {
        expect(withUnit(-12_500, 'bags')).toBe('-12.5 bags');
    });
});
