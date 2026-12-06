import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { Tone } from '@/types/crm';

const tones: Record<Tone, string> = {
    neutral: 'bg-surface-sunken text-ink before:bg-ink-muted',
    tide: 'bg-tide-soft text-tide-ink before:bg-tide',
    shoal: 'bg-shoal-soft text-shoal-ink before:bg-shoal',
    amber: 'bg-amber-soft text-amber-ink before:bg-amber',
    coral: 'bg-coral-soft text-coral-ink before:bg-coral',
};

/**
 * One or two words of status. The word carries the meaning; the colour only
 * reinforces it. `shoal` is reserved for realised value (Booked, Paid, Won).
 */
export function StatusBadge({
    tone = 'neutral',
    children,
    className,
}: {
    tone?: Tone;
    children: ReactNode;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex h-[22px] items-center gap-1.5 rounded-full px-2 text-xs font-medium tracking-[0.01em] whitespace-nowrap',
                'before:size-1.5 before:shrink-0 before:rounded-full before:content-[""]',
                tones[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}
