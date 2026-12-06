import { describe, expect, it } from 'vitest';
import {
    describeEnd,
    moduleOpen,
    moduleSetting,
    planPrice,
    quote,
    usage,
    yearlySaving,
} from '@/lib/platform';
import type { Plan, SubscriptionState } from '@/types/platform';

const business: Plan = {
    id: 2,
    code: 'business',
    name: 'Business',
    description: null,
    monthlyPrice: 399900,
    yearlyPrice: 3999000,
    userLimit: 15,
    projectLimit: 5,
    modules: ['dashboard', 'leads', 'deals'],
    isActive: true,
    isPublic: true,
    sortOrder: 2,
    groups: null,
};

const state = (daysLeft: number | null): SubscriptionState => ({
    phase: 'active',
    label: 'Active',
    tone: 'tide',
    endsAt: null,
    graceEndsAt: null,
    daysLeft,
    allowsAccess: true,
});

describe('quote', () => {
    it('adds GST the way the server does', () => {
        expect(quote(399900, 18)).toEqual({
            amount: 399900,
            gstAmount: 71982,
            total: 471882,
        });
        expect(quote(199900, 18).total).toBe(235882);
        expect(quote(100, 0).total).toBe(100);
    });
});

describe('plan prices', () => {
    it('picks the price for the cycle', () => {
        expect(planPrice(business, 'monthly')).toBe(399900);
        expect(planPrice(business, 'yearly')).toBe(3999000);
        expect(planPrice({ ...business, yearlyPrice: null }, 'yearly')).toBe(
            null,
        );
    });

    it('works out the yearly saving', () => {
        expect(yearlySaving(business)).toBe(17);
        expect(yearlySaving({ ...business, yearlyPrice: 4798800 })).toBe(null);
    });
});

describe('describeEnd', () => {
    it('words the days left', () => {
        expect(describeEnd(state(null))).toBe(null);
        expect(describeEnd(state(0))).toBe('Ends today');
        expect(describeEnd(state(1))).toBe('Ends in 1 day');
        expect(describeEnd(state(12))).toBe('Ends in 12 days');
        expect(describeEnd(state(-3))).toBe('Ended 3 days ago');
    });
});

describe('modules', () => {
    it('follows the plan unless switched for the group', () => {
        expect(moduleOpen('deals', business.modules, {})).toBe(true);
        expect(moduleOpen('expenses', business.modules, {})).toBe(false);
        expect(
            moduleOpen('expenses', business.modules, { expenses: true }),
        ).toBe(true);
        expect(moduleOpen('deals', business.modules, { deals: false })).toBe(
            false,
        );
        expect(moduleSetting('deals', {})).toBe('plan');
        expect(moduleSetting('deals', { deals: false })).toBe('off');
    });
});

describe('usage', () => {
    it('shows limits', () => {
        expect(usage(3, 5)).toBe('3 of 5');
        expect(usage(7, null)).toBe('7, no limit');
    });
});
