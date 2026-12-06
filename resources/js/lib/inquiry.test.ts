import { describe, expect, it } from 'vitest';
import { formatDuration, inquiryAbout, isLate, waitingFor } from './inquiry';

describe('formatDuration', () => {
    it('reads naturally at every scale', () => {
        expect(formatDuration(20)).toBe('under a minute');
        expect(formatDuration(45 * 60)).toBe('45 min');
        expect(formatDuration(2 * 3600)).toBe('2 h');
        expect(formatDuration(2 * 3600 + 10 * 60)).toBe('2 h 10 min');
        expect(formatDuration(26 * 3600)).toBe('1 day');
        expect(formatDuration(80 * 3600)).toBe('3 days');
    });
});

describe('waiting time', () => {
    const now = new Date('2026-12-06T10:00:00Z');

    it('measures from when the inquiry was received', () => {
        expect(waitingFor('2026-12-06T09:15:00Z', now)).toBe('45 min');
    });

    it('marks inquiries waiting over two hours as late', () => {
        expect(isLate('2026-12-06T08:30:00Z', now)).toBe(false);
        expect(isLate('2026-12-06T07:30:00Z', now)).toBe(true);
    });
});

describe('inquiryAbout', () => {
    const base = {
        property: null,
        intent: null,
        propertyType: null,
        category: null,
        bedrooms: null,
        budgetFrom: null,
        budgetTo: null,
        locations: null,
        message: null,
    };

    it('names the listing first', () => {
        expect(
            inquiryAbout({
                ...base,
                property: {
                    id: 1,
                    reference: 'P-0002',
                    name: '3 BHK, Skyline Heights',
                },
            }),
        ).toBe('3 BHK, Skyline Heights');
    });

    it('describes what they want', () => {
        expect(
            inquiryAbout({
                ...base,
                intent: { value: 'rent', label: 'Wants to rent' },
                propertyType: { value: 'flat', label: 'Flat / apartment' },
                bedrooms: 2,
                budgetTo: 65_000_00,
                locations: 'Powai',
            }),
        ).toBe(
            'Wants to rent: 2 BHK flat / apartment, up to ₹65,000 a month, Powai',
        );
    });

    it('falls back to the message', () => {
        expect(inquiryAbout({ ...base, message: 'Call me back' })).toBe(
            'Call me back',
        );
    });
});
