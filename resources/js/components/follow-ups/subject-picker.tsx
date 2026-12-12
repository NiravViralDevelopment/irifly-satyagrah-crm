import { Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatPhoneIN } from '@/lib/format';
import { lookup } from '@/routes/followups';
import type { FollowUpSubject } from '@/types/crm';

/**
 * Search the leads and customers (and, for tasks, listings) you can see, and
 * pick one. Sends the choice as two hidden fields.
 */
export function SubjectPicker({
    value,
    onChange,
    error,
    lookupUrl = lookup().url,
    label = 'Follow up with',
    placeholder = 'Name or mobile of a lead or customer',
    emptyHint = 'No lead or customer matches. To follow up an inquiry, open it and use Schedule follow-up.',
    typeName = 'subject_type',
    idName = 'subject_id',
    optional = false,
    inputId = 'fu-subject',
}: {
    value: FollowUpSubject | null;
    onChange: (subject: FollowUpSubject | null) => void;
    error?: string;
    lookupUrl?: string;
    label?: string;
    placeholder?: string;
    emptyHint?: string;
    typeName?: string;
    idName?: string;
    optional?: boolean;
    /** Needed when a form has two pickers. */
    inputId?: string;
}) {
    const [q, setQ] = useState('');
    const [results, setResults] = useState<FollowUpSubject[]>([]);
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        if (value || q.trim().length < 2) {
            setResults([]);

            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            setLoading(true);
            setFailed(false);
            fetch(`${lookupUrl}?q=${encodeURIComponent(q.trim())}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            })
                .then((r) =>
                    r.ok
                        ? r.json()
                        : Promise.reject(new Error(String(r.status))),
                )
                .then((data: { results: FollowUpSubject[] }) =>
                    setResults(data.results),
                )
                .catch((e: unknown) => {
                    if (
                        !(e instanceof DOMException && e.name === 'AbortError')
                    ) {
                        setFailed(true);
                    }
                })
                .finally(() => setLoading(false));
        }, 250);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [q, value, lookupUrl]);

    if (value) {
        return (
            <div className="flex flex-col gap-1.5">
                <span className="text-xs font-medium text-ink-muted">
                    {label}
                </span>
                <div className="flex items-center justify-between gap-2 rounded-md border border-line-strong bg-surface px-3 py-2">
                    <span className="min-w-0">
                        <span className="block truncate text-sm font-medium text-ink">
                            {value.name}
                        </span>
                        <span className="block truncate text-xs text-ink-muted">
                            {value.label}
                            {value.mobile
                                ? `, ${formatPhoneIN(value.mobile)}`
                                : ''}
                        </span>
                    </span>
                    <button
                        type="button"
                        onClick={() => {
                            onChange(null);
                            setQ('');
                        }}
                        className="rounded-sm p-1 text-ink-muted hover:bg-surface-sunken hover:text-ink"
                        aria-label="Choose someone else"
                    >
                        <X className="size-4" />
                    </button>
                </div>
                <input type="hidden" name={typeName} value={value.kind} />
                <input type="hidden" name={idName} value={value.id} />
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-1.5">
            <label
                htmlFor={inputId}
                className="text-xs font-medium text-ink-muted"
            >
                {label}
                {optional && <span className="font-normal"> (optional)</span>}
            </label>
            {optional && (
                <>
                    <input type="hidden" name={typeName} value="" />
                    <input type="hidden" name={idName} value="" />
                </>
            )}
            <div className="relative">
                <Search
                    className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-ink-muted"
                    aria-hidden="true"
                />
                <Input
                    id={inputId}
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder={placeholder}
                    autoComplete="off"
                    className="pl-8"
                    aria-invalid={error ? true : undefined}
                    aria-describedby={`${inputId}-help`}
                />
                {loading && (
                    <Spinner className="absolute top-1/2 right-2.5 -translate-y-1/2" />
                )}
            </div>
            {results.length > 0 && (
                <ul
                    className="max-h-56 overflow-y-auto rounded-md border border-line"
                    role="listbox"
                    aria-label="Matches"
                >
                    {results.map((r) => (
                        <li
                            key={`${r.kind}-${r.id}`}
                            role="option"
                            aria-selected={false}
                        >
                            <button
                                type="button"
                                onClick={() => onChange(r)}
                                className="flex w-full items-center justify-between gap-3 px-3 py-2 text-left hover:bg-surface-sunken"
                            >
                                <span className="min-w-0">
                                    <span className="block truncate text-sm text-ink">
                                        {r.name}
                                    </span>
                                    <span className="block truncate text-xs text-ink-muted">
                                        {r.label}
                                    </span>
                                </span>
                                {r.mobile && (
                                    <span className="shrink-0 text-xs text-ink-muted tabular-nums">
                                        {formatPhoneIN(r.mobile)}
                                    </span>
                                )}
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            <p
                id={`${inputId}-help`}
                className={
                    error || failed
                        ? 'text-xs text-coral-ink'
                        : 'text-xs text-ink-muted'
                }
            >
                {error ??
                    (failed
                        ? 'Search did not work. Check your connection and try again.'
                        : q.trim().length >= 2 &&
                            !loading &&
                            results.length === 0
                          ? emptyHint
                          : 'Type at least 2 letters.')}
            </p>
        </div>
    );
}
