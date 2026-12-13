import { Link, router } from '@inertiajs/react';
import {
    ChevronDown,
    LoaderCircle,
    PhoneIncoming,
    PhoneMissed,
    PhoneOutgoing,
    RotateCcw,
    Sparkles,
} from 'lucide-react';
import { useState } from 'react';
import { DictateButton } from '@/components/calls/dictate-button';
import { Button } from '@/components/ui/button';
import { OwnerAvatar, StatusBadge, TextArea } from '@/design-system';
import { appendDictation } from '@/hooks/use-dictation';
import { formatCallLength, processingNote } from '@/lib/calls';
import { formatDate, formatPhoneIN, formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { retry, update } from '@/routes/calls';
import { show as customerShow } from '@/routes/customers';
import { show as leadShow } from '@/routes/leads';
import type { Call } from '@/types/calls';

function CallIcon({ call }: { call: Call }) {
    const missed = ['missed', 'no_answer', 'busy', 'failed'].includes(
        call.status.value,
    );
    const Icon = missed
        ? PhoneMissed
        : call.direction.value === 'inbound'
          ? PhoneIncoming
          : PhoneOutgoing;

    return (
        <span
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-full',
                missed
                    ? 'bg-coral-soft text-coral-ink'
                    : 'bg-tide-soft text-tide-ink',
            )}
            aria-hidden="true"
        >
            <Icon className="size-4" />
        </span>
    );
}

function SubjectName({ call }: { call: Call }) {
    const s = call.subject;

    if (s?.kind === 'lead') {
        return (
            <Link
                href={leadShow(s.id)}
                className="font-medium text-ink hover:underline"
            >
                {s.name}
            </Link>
        );
    }

    if (s?.kind === 'customer') {
        return (
            <Link
                href={customerShow(s.id)}
                className="font-medium text-ink hover:underline"
            >
                {s.name}
            </Link>
        );
    }

    return (
        <span className="font-medium text-ink tabular-nums">
            {formatPhoneIN(call.number)}
        </span>
    );
}

function Notes({ call }: { call: Call }) {
    const [notes, setNotes] = useState(call.notes ?? '');
    const [busy, setBusy] = useState(false);
    const changed = notes.trim() !== (call.notes ?? '').trim();

    if (!call.canEdit) {
        return call.notes ? (
            <div>
                <h4 className="text-xs font-medium text-ink-muted">Notes</h4>
                <p className="mt-1 text-sm whitespace-pre-line text-ink">
                    {call.notes}
                </p>
            </div>
        ) : null;
    }

    return (
        <div className="flex flex-col gap-2">
            <label
                htmlFor={`call-notes-${call.id}`}
                className="text-xs font-medium text-ink-muted"
            >
                Your notes
            </label>
            <TextArea
                id={`call-notes-${call.id}`}
                rows={2}
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="What did they say? Type or press Speak."
            />
            <div className="flex flex-wrap items-start justify-between gap-2">
                <DictateButton
                    onText={(text) => setNotes((n) => appendDictation(n, text))}
                />
                <Button
                    size="sm"
                    className="ml-auto"
                    disabled={busy || !changed}
                    onClick={() => {
                        setBusy(true);
                        router.patch(
                            update(call.id).url,
                            { notes },
                            {
                                preserveScroll: true,
                                onFinish: () => setBusy(false),
                            },
                        );
                    }}
                >
                    Save notes
                </Button>
            </div>
        </div>
    );
}

/** One call in a list, opening to its recording, summary, transcript and notes. */
export function CallRow({
    call,
    showSubject = true,
}: {
    call: Call;
    /** Off on a lead's or customer's own page. */
    showSubject?: boolean;
}) {
    const [open, setOpen] = useState(false);
    const note = processingNote(call);
    const length = formatCallLength(call.talkSeconds);
    const hasDetails =
        Boolean(
            call.recording.url || call.summary || call.transcript.text || note,
        ) ||
        call.canEdit ||
        Boolean(call.notes);

    return (
        <li className="px-4 py-3">
            <div className="flex items-start gap-3">
                <CallIcon call={call} />
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                        {showSubject ? (
                            <SubjectName call={call} />
                        ) : (
                            <span className="font-medium text-ink">
                                {call.direction.label} call
                            </span>
                        )}
                        <StatusBadge tone={call.status.tone}>
                            {call.status.label}
                        </StatusBadge>
                        {call.interest && (
                            <StatusBadge tone={call.interest.tone}>
                                {call.interest.label}
                            </StatusBadge>
                        )}
                        {call.demo && (
                            <StatusBadge tone="amber">Demo</StatusBadge>
                        )}
                        {call.campaign && (
                            <StatusBadge tone="tide">
                                Via {call.campaign.name}
                            </StatusBadge>
                        )}
                    </div>
                    <p className="mt-0.5 text-[13px] text-ink-muted">
                        <span className="tabular-nums">
                            {formatDate(call.startedAt)},{' '}
                            {formatTime(call.startedAt)}
                        </span>
                        {length && <>, {length}</>}
                        {showSubject && call.subject && (
                            <>
                                ,{' '}
                                <span className="tabular-nums">
                                    {formatPhoneIN(call.number)}
                                </span>
                            </>
                        )}
                        {call.project && <>, {call.project.name}</>}
                    </p>
                    {call.summary && !open && (
                        <p className="mt-1 line-clamp-2 text-sm text-ink">
                            {call.summary}
                        </p>
                    )}
                    {note && !open && (
                        <p className="mt-1 flex items-center gap-1.5 text-xs text-ink-muted">
                            <LoaderCircle
                                className={cn(
                                    'size-3',
                                    !note.includes('could not') &&
                                        'animate-spin',
                                )}
                                aria-hidden="true"
                            />
                            {note}
                        </p>
                    )}
                </div>
                <div className="flex shrink-0 items-center gap-1.5">
                    {call.agent && (
                        <OwnerAvatar
                            initials={call.agent.initials}
                            name={call.agent.name}
                            avatar={call.agent.avatar}
                        />
                    )}
                    {hasDetails && (
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8 text-ink-muted"
                            aria-expanded={open}
                            aria-label={
                                open ? 'Hide call details' : 'Show call details'
                            }
                            onClick={() => setOpen((o) => !o)}
                        >
                            <ChevronDown
                                className={cn(
                                    'transition-transform',
                                    open && 'rotate-180',
                                )}
                            />
                        </Button>
                    )}
                </div>
            </div>

            {open && (
                <div className="mt-3 ml-12 flex flex-col gap-4 rounded-md border border-line bg-surface-sunken/50 p-3">
                    {call.recording.url && (
                        <audio
                            controls
                            preload="none"
                            src={call.recording.url}
                            className="w-full max-w-md"
                            aria-label="Call recording"
                        >
                            <a href={call.recording.url}>
                                Download the recording
                            </a>
                        </audio>
                    )}

                    {call.summary && (
                        <div>
                            <h4 className="flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                                <Sparkles
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                Summary, written by AI
                            </h4>
                            <p className="mt-1 text-sm text-ink">
                                {call.summary}
                            </p>
                            {call.keyPoints.length > 0 && (
                                <ul className="mt-2 list-disc space-y-0.5 pl-5 text-sm text-ink">
                                    {call.keyPoints.map((p) => (
                                        <li key={p}>{p}</li>
                                    ))}
                                </ul>
                            )}
                            {call.nextStep && (
                                <p className="mt-2 text-sm text-ink">
                                    <span className="font-medium">Next: </span>
                                    {call.nextStep}
                                </p>
                            )}
                        </div>
                    )}

                    {note && (
                        <p className="flex items-center gap-1.5 text-xs text-ink-muted">
                            {!note.includes('could not') && (
                                <LoaderCircle
                                    className="size-3 animate-spin"
                                    aria-hidden="true"
                                />
                            )}
                            {note}
                            {call.problem && (
                                <span className="text-coral-ink">
                                    {call.problem}
                                </span>
                            )}
                        </p>
                    )}
                    {call.canRetry && (
                        <div>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    router.post(
                                        retry(call.id).url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <RotateCcw />
                                Try again
                            </Button>
                        </div>
                    )}

                    {call.transcript.text && (
                        <details>
                            <summary className="cursor-pointer text-xs font-medium text-tide-ink">
                                Read the transcript
                            </summary>
                            <p className="mt-2 max-h-80 overflow-y-auto text-sm whitespace-pre-line text-ink">
                                {call.transcript.text}
                            </p>
                            <p className="mt-1 text-xs text-ink-muted">
                                Written automatically from the recording, so
                                some words may be wrong.
                            </p>
                        </details>
                    )}

                    <Notes call={call} />
                </div>
            )}
        </li>
    );
}
