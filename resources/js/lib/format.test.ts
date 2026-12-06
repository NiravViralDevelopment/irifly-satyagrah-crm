import { describe, expect, it } from 'vitest';
import {
    describeFollowUp,
    formatBudget,
    toDateTimeLocal,
    financialYear,
    formatDate,
    formatDateNumeric,
    formatINR,
    formatINRShort,
    formatPhoneIN,
    formatTime,
    rupeesInWords,
} from './format';

describe('formatINR', () => {
    it('groups digits the Indian way', () => {
        expect(formatINR(123456700)).toBe('₹12,34,567');
        expect(formatINR(99900)).toBe('₹999');
        expect(formatINR(0)).toBe('₹0');
    });

    it('shows paise only when present', () => {
        expect(formatINR(123456750)).toBe('₹12,34,567.50');
        expect(formatINR(5)).toBe('₹0.05');
    });

    it('keeps the sign for refunds and credits', () => {
        expect(formatINR(-250000)).toBe('-₹2,500');
    });
});

describe('formatINRShort', () => {
    it('uses lakhs and crores, never K or M', () => {
        expect(formatINRShort(9200000)).toBe('₹92,000');
        expect(formatINRShort(184000000)).toBe('₹18.4 L');
        expect(formatINRShort(1350000000)).toBe('₹1.35 Cr');
        expect(formatINRShort(10000000)).toBe('₹1.0 L');
    });
});

describe('rupeesInWords', () => {
    it('spells amounts in the Indian system', () => {
        expect(rupeesInWords(25000000)).toBe('Two lakh fifty thousand rupees');
        expect(rupeesInWords(1350000000)).toBe(
            'One crore thirty-five lakh rupees',
        );
        expect(rupeesInWords(100)).toBe('One rupee');
        expect(rupeesInWords(0)).toBe('Zero rupees');
        expect(rupeesInWords(9999900)).toBe(
            'Ninety-nine thousand nine hundred ninety-nine rupees',
        );
    });
});

describe('dates and times', () => {
    const when = '2026-12-05T06:00:00Z'; // 11:30 am in India

    it('formats dates for text and inputs in India time', () => {
        expect(formatDate(when)).toBe('05 Dec 2026');
        expect(formatDateNumeric(when)).toBe('05/12/2026');
        expect(formatTime(when)).toBe('11:30 am');
    });

    it('labels the Indian financial year', () => {
        expect(financialYear('2026-12-05T06:00:00Z')).toBe('FY 2026–27');
        expect(financialYear('2027-03-31T06:00:00Z')).toBe('FY 2026–27');
        expect(financialYear('2027-04-01T06:00:00Z')).toBe('FY 2027–28');
    });
});

describe('formatPhoneIN', () => {
    it('groups Indian mobile numbers 5 and 5', () => {
        expect(formatPhoneIN('9820041123')).toBe('+91 98200 41123');
        expect(formatPhoneIN('+91 98200-41123')).toBe('+91 98200 41123');
        expect(formatPhoneIN('12345')).toBe('12345');
    });
});

describe('describeFollowUp', () => {
    const now = new Date('2026-12-05T06:00:00Z'); // 11:30 am IST

    it('names today and tomorrow', () => {
        expect(describeFollowUp('2026-12-05T10:30:00Z', now)).toEqual({
            text: 'Today, 4:00 pm',
            overdue: false,
        });
        expect(describeFollowUp('2026-12-06T05:30:00Z', now)).toEqual({
            text: 'Tomorrow, 11:00 am',
            overdue: false,
        });
    });

    it('counts days overdue', () => {
        expect(describeFollowUp('2026-12-03T06:00:00Z', now)).toEqual({
            text: '2 days overdue',
            overdue: true,
        });
    });

    it('shows a date further out', () => {
        expect(describeFollowUp('2026-12-12T05:30:00Z', now).text).toBe(
            '12 Dec, 11:00 am',
        );
    });
});

describe('formatBudget and toDateTimeLocal', () => {
    it('describes budget ranges in lakhs and crores', () => {
        expect(formatBudget(1_20_00_000_00, 1_50_00_000_00)).toBe(
            '₹1.20 Cr – ₹1.50 Cr',
        );
        expect(formatBudget(null, 90_00_000_00)).toBe('Up to ₹90.0 L');
        expect(formatBudget(45_000_00, null)).toBe('From ₹45,000');
        expect(formatBudget(null, null)).toBeNull();
    });

    it('converts UTC to an India-time datetime-local value', () => {
        expect(toDateTimeLocal('2030-01-10T05:30:00Z')).toBe(
            '2030-01-10T11:00',
        );
        expect(toDateTimeLocal(null)).toBe('');
    });
});
