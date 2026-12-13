import { router } from '@inertiajs/react';
import { useState } from 'react';
import { DictateButton } from '@/components/calls/dictate-button';
import { Button } from '@/components/ui/button';
import { TextArea } from '@/design-system';
import { appendDictation } from '@/hooks/use-dictation';
import { cn } from '@/lib/utils';

/** Add a note or log a call on a record's timeline. Posts { type, body } to `url`. */
export function ActivityComposer({
    url,
    allowCalls = true,
}: {
    url: string;
    /** Listings take notes only. */
    allowCalls?: boolean;
}) {
    const [type, setType] = useState<'note' | 'call'>('note');
    const [body, setBody] = useState('');
    const [errors, setErrors] = useState<Record<string, string | undefined>>(
        {},
    );
    const [busy, setBusy] = useState(false);

    const save = () => {
        setBusy(true);
        router.post(
            url,
            { type, body },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBody('');
                    setErrors({});
                },
                onError: setErrors,
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <div className="border-b border-line px-4 py-3">
            <div
                className={cn('mb-2 flex gap-1', !allowCalls && 'hidden')}
                role="group"
                aria-label="Activity type"
            >
                {(allowCalls
                    ? (['note', 'call'] as const)
                    : (['note'] as const)
                ).map((t) => (
                    <button
                        key={t}
                        type="button"
                        aria-pressed={type === t}
                        onClick={() => setType(t)}
                        className={cn(
                            'h-control-sm rounded-md px-3 text-[13px] font-medium',
                            type === t
                                ? 'bg-tide-soft text-tide-ink'
                                : 'text-ink-muted hover:bg-surface-sunken',
                        )}
                    >
                        {t === 'note' ? 'Add note' : 'Log call'}
                    </button>
                ))}
            </div>
            <TextArea
                aria-label={
                    type === 'note' ? 'Note' : 'What was discussed on the call'
                }
                placeholder={
                    type === 'note'
                        ? 'Write a note for your team'
                        : 'What was discussed on the call?'
                }
                value={body}
                onChange={(e) => setBody(e.target.value)}
                invalid={Boolean(errors.body)}
                rows={2}
            />
            {errors.body && (
                <p className="mt-1 text-xs text-coral-ink">{errors.body}</p>
            )}
            <div className="mt-2 flex flex-wrap items-start justify-between gap-2">
                <DictateButton
                    onText={(text) => setBody((b) => appendDictation(b, text))}
                />
                <Button
                    size="sm"
                    className="ml-auto"
                    disabled={busy || !body.trim()}
                    onClick={save}
                >
                    {type === 'note' ? 'Save note' : 'Log call'}
                </Button>
            </div>
        </div>
    );
}
