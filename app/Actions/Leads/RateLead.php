<?php

namespace App\Actions\Leads;

use App\Enums\ActivityType;
use App\Enums\LeadRating;
use App\Models\Lead;
use App\Models\User;

/**
 * Mark a lead hot, warm or cold. A person can set it by hand; a site visit,
 * a call summary or the customer's own feedback sets it too, since each is
 * newer news about the lead. Every change goes on the timeline with its reason.
 */
final class RateLead
{
    public const SOURCES = ['manual', 'visit', 'call', 'feedback'];

    public function handle(Lead $lead, ?LeadRating $rating, ?User $by, string $source = 'manual'): Lead
    {
        if ($lead->rating === $rating) {
            // Same rating again: only refresh when it was set, so it stops looking out of date.
            if ($rating !== null) {
                $lead->forceFill(['rating_source' => $source, 'rating_set_at' => now()])->save();
            }

            return $lead;
        }

        $from = $lead->rating;
        $lead->forceFill([
            'rating' => $rating,
            'rating_source' => $rating !== null ? $source : null,
            'rating_set_at' => $rating !== null ? now() : null,
        ])->save();

        $lead->log(ActivityType::RatingChanged, $by, null, array_filter([
            'from' => $from?->value,
            'to' => $rating?->value,
            'source' => $source,
        ]));

        return $lead;
    }

    /**
     * The rating the team should probably give now: a hot or warm lead nobody
     * has spoken to for three weeks has likely cooled. Null when nothing changes.
     */
    public static function suggestion(Lead $lead): ?LeadRating
    {
        if ($lead->rating === null || $lead->rating === LeadRating::Cold || $lead->status->isClosed()) {
            return null;
        }

        $last = max(
            ($lead->last_contacted_at ?? $lead->created_at)->getTimestamp(),
            ($lead->rating_set_at ?? $lead->created_at)->getTimestamp(),
        );

        return $last < now()->subDays(LeadRating::STALE_DAYS)->getTimestamp() ? $lead->rating->cooler() : null;
    }
}
