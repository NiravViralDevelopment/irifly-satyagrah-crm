import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** A figure with its label underneath, for overview rows. */
export function Stat({
    label,
    value,
    hint,
    className,
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'rounded-lg border border-line bg-surface px-4 py-3',
                className,
            )}
        >
            <p className="text-2xl font-semibold text-ink tabular-nums">
                {value}
            </p>
            <p className="text-sm text-ink-muted">{label}</p>
            {hint && <p className="mt-1 text-xs text-ink-muted">{hint}</p>}
        </div>
    );
}
