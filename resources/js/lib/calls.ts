import type { Call } from '@/types/calls';

/** 252 -> "4 min 12 s", 45 -> "45 s", 3720 -> "1 h 2 min". */
export function formatCallLength(seconds: number | null | undefined): string {
    if (seconds === null || seconds === undefined || seconds <= 0) {
        return '';
    }

    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const rest = seconds % 60;

    if (hours > 0) {
        return minutes > 0 ? `${hours} h ${minutes} min` : `${hours} h`;
    }

    if (minutes > 0) {
        return rest > 0 ? `${minutes} min ${rest} s` : `${minutes} min`;
    }

    return `${rest} s`;
}

/** Total talk time for a headline figure: "2 h 15 min", "18 min", "0 min". */
export function formatTalkTime(seconds: number): string {
    if (seconds < 60) {
        return seconds > 0 ? '1 min' : '0 min';
    }

    const hours = Math.floor(seconds / 3600);
    const minutes = Math.round((seconds % 3600) / 60);

    return hours > 0 ? `${hours} h ${minutes} min` : `${minutes} min`;
}

/** Answered share of calls, as a whole percentage. */
export function answerRate(answered: number, calls: number): number {
    return calls > 0 ? Math.round((answered / calls) * 100) : 0;
}

/** What is happening with a call's recording, transcript and summary, in a few words. */
export function processingNote(call: Call): string | null {
    const { recording, transcript } = call;

    if (recording.status === 'pending' || recording.status === 'processing') {
        return 'Saving the recording…';
    }

    if (recording.status === 'failed') {
        return 'The recording could not be saved.';
    }

    if (transcript.status === 'pending' || transcript.status === 'processing') {
        return 'Writing the transcript…';
    }

    if (transcript.status === 'failed') {
        return 'The transcript could not be written.';
    }

    if (transcript.status === 'done' && !call.summary && transcript.text) {
        return call.problem
            ? 'The summary could not be written.'
            : 'Writing the summary…';
    }

    return null;
}

/** A call still being worked on in the background, so the page should refresh. */
export function isProcessing(call: Call): boolean {
    const busy = (s: string | null) => s === 'pending' || s === 'processing';

    return (
        busy(call.recording.status) ||
        busy(call.transcript.status) ||
        (call.transcript.status === 'done' &&
            Boolean(call.transcript.text) &&
            !call.summary &&
            !call.problem)
    );
}
