import { cn } from '@/lib/utils';

/** One headline figure at the top of a page or report. */
export function Tile({
    label,
    value,
    hint,
    tone,
}: {
    label: string;
    value: string;
    hint: string;
    tone?: 'coral' | 'amber';
}) {
    return (
        <div className="min-w-0 rounded-lg border border-line bg-surface p-3 sm:p-4">
            <p className="text-xs text-ink-muted">{label}</p>
            <p
                className={cn(
                    'mt-1 text-xl font-semibold tabular-nums sm:text-2xl',
                    tone === 'coral' && 'text-coral-ink',
                    tone === 'amber' && 'text-amber-ink',
                    !tone && 'text-ink',
                )}
            >
                {value}
            </p>
            <p className="mt-0.5 text-xs text-ink-muted sm:text-[13px]">
                {hint}
            </p>
        </div>
    );
}
