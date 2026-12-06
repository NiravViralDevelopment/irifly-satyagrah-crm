import { useMemo } from 'react';
import { Input } from '@/components/ui/input';
import { Field } from '@/design-system';
import { quickTimes } from '@/lib/follow-ups';
import { cn } from '@/lib/utils';

/** Date and time with one-tap choices: in an hour, this evening, tomorrow morning and so on. */
export function WhenField({
    id,
    name,
    label,
    value,
    onChange,
    error,
}: {
    id: string;
    name: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
}) {
    const quick = useMemo(() => quickTimes(), []);

    return (
        <Field label={label} htmlFor={id} error={error}>
            <div
                className="flex flex-wrap gap-1.5"
                role="group"
                aria-label="Quick times"
            >
                {quick.map((q) => (
                    <button
                        key={q.label}
                        type="button"
                        onClick={() => onChange(q.value)}
                        aria-pressed={value === q.value}
                        className={cn(
                            'rounded-full border px-2.5 py-1 text-xs font-medium',
                            value === q.value
                                ? 'border-tide bg-tide-soft text-tide-ink'
                                : 'border-line-strong text-ink hover:bg-surface-sunken',
                        )}
                    >
                        {q.label}
                    </button>
                ))}
            </div>
            <Input
                id={id}
                name={name}
                type="datetime-local"
                required
                value={value}
                onChange={(e) => onChange(e.target.value)}
                aria-invalid={error ? true : undefined}
            />
        </Field>
    );
}
