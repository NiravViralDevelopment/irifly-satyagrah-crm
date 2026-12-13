import { describe, expect, it } from 'vitest';
import {
    answerRate,
    formatCallLength,
    formatTalkTime,
    isProcessing,
    processingNote,
} from '@/lib/calls';
import type { Call } from '@/types/calls';

const call = (overrides: Partial<Call> = {}): Call => ({
    id: 1,
    direction: { value: 'outbound', label: 'Outgoing' },
    status: { value: 'completed', label: 'Answered', tone: 'shoal' },
    startedAt: '2026-12-13T05:00:00Z',
    talkSeconds: 120,
    number: '+919820041123',
    subject: null,
    agent: null,
    project: null,
    demo: false,
    campaign: null,
    recording: { status: 'done', url: '/calls/1/recording' },
    transcript: {
        status: 'done',
        text: 'Speaker 1: Namaste',
        language: 'hi-IN',
    },
    summary: 'They want a 2 BHK.',
    keyPoints: [],
    interest: null,
    nextStep: null,
    notes: null,
    problem: null,
    canRetry: false,
    canEdit: true,
    ...overrides,
});

describe('formatCallLength', () => {
    it('reads like speech', () => {
        expect(formatCallLength(45)).toBe('45 s');
        expect(formatCallLength(252)).toBe('4 min 12 s');
        expect(formatCallLength(300)).toBe('5 min');
        expect(formatCallLength(3720)).toBe('1 h 2 min');
    });

    it('is empty for calls nobody talked on', () => {
        expect(formatCallLength(0)).toBe('');
        expect(formatCallLength(null)).toBe('');
    });
});

describe('formatTalkTime', () => {
    it('rounds to minutes', () => {
        expect(formatTalkTime(0)).toBe('0 min');
        expect(formatTalkTime(20)).toBe('1 min');
        expect(formatTalkTime(1090)).toBe('18 min');
        expect(formatTalkTime(8100)).toBe('2 h 15 min');
    });
});

describe('answerRate', () => {
    it('is a whole percentage, and 0 with no calls', () => {
        expect(answerRate(2, 3)).toBe(67);
        expect(answerRate(0, 0)).toBe(0);
    });
});

describe('processing', () => {
    it('is quiet once the summary is written', () => {
        expect(processingNote(call())).toBeNull();
        expect(isProcessing(call())).toBe(false);
    });

    it('follows the recording, then the transcript, then the summary', () => {
        expect(
            processingNote(
                call({ recording: { status: 'pending', url: null } }),
            ),
        ).toBe('Saving the recording…');
        expect(
            processingNote(
                call({
                    transcript: {
                        status: 'processing',
                        text: null,
                        language: null,
                    },
                }),
            ),
        ).toBe('Writing the transcript…');
        expect(processingNote(call({ summary: null }))).toBe(
            'Writing the summary…',
        );
        expect(isProcessing(call({ summary: null }))).toBe(true);
    });

    it('stops waiting when the summary failed', () => {
        const failed = call({ summary: null, problem: 'Summary: busy' });

        expect(processingNote(failed)).toBe(
            'The summary could not be written.',
        );
        expect(isProcessing(failed)).toBe(false);
    });
});
