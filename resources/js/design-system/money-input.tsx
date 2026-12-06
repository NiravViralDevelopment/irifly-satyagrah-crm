import { useId, useState } from 'react';
import { formatINR, rupeesInWords } from '@/lib/format';
import { cn } from '@/lib/utils';

/** Indian grouping while typing: "250000" -> "2,50,000". */
function groupDigits(digits: string): string {
    return digits ? formatINR(Number(digits) * 100).replace('₹', '') : '';
}

/**
 * Rupee amount field. Submits what the user sees ("2,50,000"); the server
 * strips the commas. The helper line spells the amount out so slips are caught.
 */
export function MoneyInput({
    label,
    name,
    defaultValue = null,
    error,
    optional,
    onValueChange,
    className,
}: {
    label: string;
    name?: string;
    /** Paise. */
    defaultValue?: number | null;
    error?: string;
    optional?: boolean;
    onValueChange?: (paise: number | null) => void;
    className?: string;
}) {
    const id = useId();
    const [digits, setDigits] = useState(
        defaultValue === null ? '' : String(Math.round(defaultValue / 100)),
    );
    const paise = digits ? Number(digits) * 100 : null;

    return (
        <div className={cn('flex flex-col gap-1.5', className)}>
            <label htmlFor={id} className="text-xs font-medium text-ink-muted">
                {label}
                {optional && <span className="font-normal"> (optional)</span>}
            </label>
            <div
                className={cn(
                    'flex h-control-md items-center rounded-md border bg-surface px-3 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus',
                    error ? 'border-coral' : 'border-line-strong',
                )}
            >
                <span className="mr-2 border-r border-line pr-2 text-ink-muted">
                    ₹
                </span>
                <input
                    id={id}
                    name={name}
                    inputMode="numeric"
                    autoComplete="off"
                    aria-invalid={error ? true : undefined}
                    aria-describedby={`${id}-help`}
                    className="min-w-0 flex-1 bg-transparent text-sm text-ink tabular-nums outline-none"
                    value={groupDigits(digits)}
                    onChange={(e) => {
                        const next = e.target.value
                            .replace(/\D/g, '')
                            .replace(/^0+(?=\d)/, '')
                            .slice(0, 11);
                        setDigits(next);
                        onValueChange?.(next ? Number(next) * 100 : null);
                    }}
                />
            </div>
            <p
                id={`${id}-help`}
                className={cn(
                    'min-h-4 text-xs',
                    error ? 'text-coral-ink' : 'text-ink-muted',
                )}
            >
                {error ?? (paise ? rupeesInWords(paise) : '')}
            </p>
        </div>
    );
}
