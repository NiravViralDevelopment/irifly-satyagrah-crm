import { describe, expect, it } from 'vitest';
import type { Requirement } from '@/types/crm';
import { describeArea, describePrice, describeProperty } from './customer';

const base: Requirement = {
    id: 1,
    intent: { value: 'buy', label: 'Wants to buy' },
    priceLabel: 'Budget',
    category: null,
    propertyType: null,
    bedrooms: null,
    budgetFrom: null,
    budgetTo: null,
    areaFrom: null,
    areaTo: null,
    locations: null,
    timeline: null,
    loanRequired: null,
    notes: null,
    status: { value: 'active', label: 'Active', tone: 'tide' },
    createdAt: '2026-12-01T10:00:00Z',
};

const lakh = 1_00_000 * 100;

describe('describeProperty', () => {
    it('combines bedrooms and type', () => {
        expect(
            describeProperty({
                ...base,
                bedrooms: 3,
                propertyType: { value: 'flat', label: 'Flat / apartment' },
            }),
        ).toBe('3 BHK flat / apartment');
    });

    it('falls back to the category, then to any property', () => {
        expect(
            describeProperty({
                ...base,
                category: { value: 'commercial', label: 'Commercial' },
            }),
        ).toBe('Commercial');
        expect(describeProperty(base)).toBe('Any property');
        expect(describeProperty({ ...base, bedrooms: 2 })).toBe(
            '2 BHK, any type',
        );
    });
});

describe('describePrice', () => {
    it('shows a budget range for buyers', () => {
        expect(
            describePrice({
                ...base,
                budgetFrom: 120 * lakh,
                budgetTo: 150 * lakh,
            }),
        ).toBe('₹1.20 Cr – ₹1.50 Cr');
    });

    it('shows one expected price for sellers', () => {
        expect(
            describePrice({
                ...base,
                intent: { value: 'sell', label: 'Wants to sell' },
                budgetFrom: 95 * lakh,
            }),
        ).toBe('₹95.0 L');
    });

    it('adds "a month" to rent', () => {
        expect(
            describePrice({
                ...base,
                intent: { value: 'rent', label: 'Wants to rent' },
                budgetTo: 70_000 * 100,
            }),
        ).toMatch(/a month$/);
    });

    it('is null when no amount is set', () => {
        expect(describePrice(base)).toBeNull();
    });
});

describe('describeArea', () => {
    it('formats ranges and single values in Indian grouping', () => {
        expect(describeArea({ ...base, areaFrom: 1200, areaTo: 1800 })).toBe(
            '1,200 – 1,800 sq ft',
        );
        expect(describeArea({ ...base, areaFrom: 900 })).toBe('From 900 sq ft');
        expect(describeArea(base)).toBeNull();
    });
});
