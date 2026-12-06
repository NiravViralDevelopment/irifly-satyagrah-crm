import { useId, useState } from 'react';
import { cn } from '@/lib/utils';

const toDigits = (value: string | null | undefined) => {
    const d = (value ?? '').replace(/\D/g, '');

    return d.length === 12 && d.startsWith('91') ? d.slice(2) : d.slice(0, 10);
};

const display = (digits: string) =>
    digits.length > 5 ? `${digits.slice(0, 5)} ${digits.slice(5)}` : digits;

/** Indian mobile number with a fixed +91. Accepts "+919820041123" as defaultValue. */
export function PhoneInput({
    label,
    name,
    defaultValue,
    error,
    hint,
    required,
    className,
}: {
    label: string;
    name?: string;
    defaultValue?: string | null;
    error?: string;
    hint?: string;
    required?: boolean;
    className?: string;
}) {
    const id = useId();
    const [digits, setDigits] = useState(toDigits(defaultValue));

    return (
        <div className={cn('flex flex-col gap-1.5', className)}>
            <label htmlFor={id} className="text-xs font-medium text-ink-muted">
                {label}
            </label>
            <div
                className={cn(
                    'flex h-control-md items-center rounded-md border bg-surface px-3 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus',
                    error ? 'border-coral' : 'border-line-strong',
                )}
            >
                <span className="mr-2 border-r border-line pr-2 text-ink-muted">
                    +91
                </span>
                <input
                    id={id}
                    name={name}
                    type="tel"
                    inputMode="tel"
                    autoComplete="tel-national"
                    required={required}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={`${id}-help`}
                    className="min-w-0 flex-1 bg-transparent text-sm text-ink tabular-nums outline-none"
                    value={display(digits)}
                    onChange={(e) => setDigits(toDigits(e.target.value))}
                />
            </div>
            {(error || hint) && (
                <p
                    id={`${id}-help`}
                    className={cn(
                        'text-xs',
                        error ? 'text-coral-ink' : 'text-ink-muted',
                    )}
                >
                    {error ?? hint}
                </p>
            )}
        </div>
    );
}
