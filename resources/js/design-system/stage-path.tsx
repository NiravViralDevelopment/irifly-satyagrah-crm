import { cn } from '@/lib/utils';

type Stage = { key: string; label: string; meta?: string };

/**
 * Where one deal or lead sits in its pipeline. Completed span = wing sweep,
 * current stage = tide ring, upcoming = hollow nodes. A won deal fills shoal.
 */
export function StagePath({
    stages,
    current,
    won = false,
    className,
}: {
    stages: Stage[];
    /** Index of the current stage; -1 when the lead is lost or not on this pipeline. */
    current: number;
    won?: boolean;
    className?: string;
}) {
    const n = stages.length;
    const edge = 50 / n;
    const fillTo = won
        ? 100 - edge
        : current < 0
          ? edge
          : (current + 0.5) * (100 / n);

    return (
        <ol
            className={cn('relative grid pt-1', className)}
            style={{ gridTemplateColumns: `repeat(${n}, minmax(0, 1fr))` }}
            aria-label={
                current >= 0
                    ? `Stage ${current + 1} of ${n}: ${stages[current]?.label}`
                    : 'Stages'
            }
        >
            <span
                aria-hidden="true"
                className="absolute top-[10px] h-1 rounded-full bg-surface-sunken"
                style={{ left: `${edge}%`, right: `${edge}%` }}
            />
            <span
                aria-hidden="true"
                className={cn(
                    'absolute top-[10px] h-1 rounded-full',
                    won ? 'bg-shoal' : 'wing-sweep',
                )}
                style={{
                    left: `${edge}%`,
                    width: `${Math.max(0, fillTo - edge)}%`,
                }}
            />
            {stages.map((stage, i) => {
                const done = won || i < current;
                const isCurrent = !won && i === current;

                return (
                    <li
                        key={stage.key}
                        aria-current={isCurrent ? 'step' : undefined}
                        className={cn(
                            'relative flex flex-col items-center gap-2 text-center text-[13px] leading-[18px]',
                            isCurrent
                                ? 'font-semibold text-ink'
                                : 'text-ink-muted',
                        )}
                    >
                        <span
                            className={cn(
                                'size-4 rounded-full border-[1.5px] bg-surface',
                                done &&
                                    (won || i === 0
                                        ? 'border-shoal bg-shoal'
                                        : 'border-lagoon bg-lagoon'),
                                isCurrent && 'border-4 border-tide',
                                !done && !isCurrent && 'border-line-strong',
                            )}
                        />
                        {/* On a phone there is room only for the current stage's name. */}
                        <span
                            className={cn(
                                isCurrent || (won && i === n - 1)
                                    ? 'max-sm:whitespace-nowrap'
                                    : 'max-sm:sr-only',
                            )}
                        >
                            {stage.label}
                        </span>
                        <span className="min-h-4 text-xs leading-4 font-normal text-ink-muted tabular-nums">
                            {stage.meta}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
