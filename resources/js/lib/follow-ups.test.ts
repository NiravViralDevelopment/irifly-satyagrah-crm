import { describe, expect, it } from 'vitest';
import { quickTimes } from '@/lib/follow-ups';

describe('quickTimes', () => {
    it('works in India time whatever the moment', () => {
        // 06:00 UTC is 11:30 am in India, a Saturday.
        const times = quickTimes(new Date('2026-12-05T06:00:00Z'));

        expect(times).toEqual([
            { label: 'In 1 hour', value: '2026-12-05T12:30' },
            { label: 'This evening', value: '2026-12-05T18:00' },
            { label: 'Tomorrow morning', value: '2026-12-06T10:00' },
            { label: 'In 3 days', value: '2026-12-08T10:00' },
            { label: 'Next week', value: '2026-12-07T10:00' },
        ]);
    });

    it('skips this evening late in the day and rolls over months', () => {
        // 13:00 UTC is 6:30 pm in India on 31 December.
        const times = quickTimes(new Date('2026-12-31T13:00:00Z'));

        expect(times.map((t) => t.label)).not.toContain('This evening');
        expect(times[0].value).toBe('2026-12-31T19:30');
        expect(times[1].value).toBe('2027-01-01T10:00');
    });

    it('rounds the next hour up to a quarter', () => {
        // 05:07 UTC is 10:37 am in India.
        expect(quickTimes(new Date('2026-12-07T05:07:00Z'))[0].value).toBe(
            '2026-12-07T11:45',
        );
    });
});
