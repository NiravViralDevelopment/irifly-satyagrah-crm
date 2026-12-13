import { router } from '@inertiajs/react';
import { Flame, Snowflake, Sun } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { rating as rateLead } from '@/routes/leads';
import type { LeadDetail, ToneOption } from '@/types/crm';

export const ratingIcons: Record<string, LucideIcon> = {
    hot: Flame,
    warm: Sun,
    cold: Snowflake,
};

const sourceWords: Record<string, string> = {
    manual: 'Set by hand',
    visit: 'From the site visit',
    call: 'From the call summary',
    feedback: 'From their visit feedback',
};

/** A small "Hot" pill with its icon, for lists and the board. */
export function RatingPill({
    rating,
    className,
}: {
    rating: ToneOption | null;
    className?: string;
}) {
    if (!rating) {
        return null;
    }

    const Icon = ratingIcons[rating.value] ?? Sun;

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1 rounded-full px-1.5 py-0.5 text-[11px] leading-none font-medium',
                rating.value === 'hot' && 'bg-coral-soft text-coral-ink',
                rating.value === 'warm' && 'bg-amber-soft text-amber-ink',
                rating.value === 'cold' && 'bg-surface-sunken text-ink-muted',
                className,
            )}
        >
            <Icon className="size-3" aria-hidden="true" />
            {rating.label}
        </span>
    );
}

/** Hot, warm or cold on the lead's page, with the suggestion when it has gone stale. */
export function LeadRatingPicker({
    lead,
    ratings,
    canEdit,
}: {
    lead: LeadDetail;
    ratings: ToneOption[];
    canEdit: boolean;
}) {
    const [busy, setBusy] = useState(false);

    const set = (value: string | null) => {
        setBusy(true);
        router.patch(
            rateLead(lead.id).url,
            { rating: value },
            { preserveScroll: true, onFinish: () => setBusy(false) },
        );
    };

    return (
        <div className="flex flex-col gap-2">
            <div
                className="grid grid-cols-3 gap-1.5"
                role="group"
                aria-label="How likely to buy"
            >
                {ratings.map((r) => {
                    const Icon = ratingIcons[r.value] ?? Sun;
                    const active = lead.rating?.value === r.value;

                    return (
                        <button
                            key={r.value}
                            type="button"
                            disabled={!canEdit || busy}
                            aria-pressed={active}
                            onClick={() => set(active ? null : r.value)}
                            className={cn(
                                'flex h-control-sm items-center justify-center gap-1.5 rounded-md border text-[13px] font-medium disabled:cursor-default',
                                active
                                    ? r.value === 'hot'
                                        ? 'border-coral bg-coral-soft text-coral-ink'
                                        : r.value === 'warm'
                                          ? 'border-amber bg-amber-soft text-amber-ink'
                                          : 'border-line-strong bg-surface-sunken text-ink'
                                    : 'border-line-strong text-ink-muted enabled:hover:bg-surface-sunken',
                            )}
                        >
                            <Icon className="size-3.5" aria-hidden="true" />
                            {r.label}
                        </button>
                    );
                })}
            </div>
            {lead.rating && lead.ratingSource && (
                <p className="text-xs text-ink-muted">
                    {sourceWords[lead.ratingSource] ?? 'Set'}
                    {lead.ratingSetAt && <>, {formatDate(lead.ratingSetAt)}</>}
                </p>
            )}
            {canEdit && lead.ratingSuggestion && (
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-md bg-amber-soft px-3 py-2 text-xs text-amber-ink">
                    <span>
                        No contact for three weeks. Still{' '}
                        {lead.rating?.label.toLowerCase()}?
                    </span>
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={busy}
                        onClick={() => set(lead.ratingSuggestion!.value)}
                    >
                        Mark {lead.ratingSuggestion.label.toLowerCase()}
                    </Button>
                </div>
            )}
        </div>
    );
}
