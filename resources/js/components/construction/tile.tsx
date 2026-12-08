import { cn } from '@/lib/utils';

/** One headline figure on a construction page. */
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
        <div className="rounded-lg border border-line bg-surface p-4">
            <p className="text-xs text-ink-muted">{label}</p>
            <p
                className={cn(
                    'mt-1 text-2xl font-semibold tabular-nums',
                    tone === 'coral' && 'text-coral-ink',
                    tone === 'amber' && 'text-amber-ink',
                    !tone && 'text-ink',
                )}
            >
                {value}
            </p>
            <p className="mt-0.5 text-[13px] text-ink-muted">{hint}</p>
        </div>
    );
}
