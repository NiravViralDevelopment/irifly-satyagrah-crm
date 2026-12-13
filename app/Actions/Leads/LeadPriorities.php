<?php

namespace App\Actions\Leads;

use App\Enums\FollowUpStatus;
use App\Enums\LeadRating;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\SiteVisit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Which of a salesperson's leads need them today, and what to do about each:
 * the "smart reminders". Plain rules, so the list is the same every time and
 * needs no outside service:
 *
 *  - a new lead nobody has called yet,
 *  - a negotiation that has gone quiet,
 *  - a hot lead with no contact for two days,
 *  - a lead who saw the site and has heard nothing since,
 *  - a warm or hot lead with no follow-up planned,
 *  - a warm lead going cold,
 *  - anyone else not contacted for ten days.
 *
 * Leads with a follow-up due today or overdue are left out of the list: they
 * are already on the follow-up list. Works without a signed-in user, for the
 * morning email.
 */
final class LeadPriorities
{
    public const LIMIT = 8;

    /**
     * The leads assigned to one person that need them most, best first.
     *
     * @return list<array{lead: Lead, score: int, kind: string, reason: string, step: string}>
     */
    public static function forUser(int $companyId, int $userId, ?int $projectId, CarbonImmutable $now, string $timezone, int $limit = self::LIMIT): array
    {
        $endOfToday = $now->setTimezone($timezone)->endOfDay()->utc();

        $leads = Lead::query()->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('assigned_to', $userId)
            ->whereNotIn('status', [LeadStatus::Converted->value, LeadStatus::Lost->value])
            ->when($projectId !== null, fn ($q) => $q->where('project_id', $projectId))
            ->where(fn ($q) => $q->whereNull('rating')->orWhere('rating', '!=', LeadRating::Cold->value))
            ->where(fn ($q) => $q->whereNull('last_contacted_at')->orWhere('last_contacted_at', '<=', $now->subDay()))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('follow_ups')
                ->whereColumn('follow_ups.lead_id', 'leads.id')
                ->where('follow_ups.status', FollowUpStatus::Pending->value)
                ->where('follow_ups.due_at', '<=', $endOfToday))
            ->orderByRaw('coalesce(last_contacted_at, created_at)')
            ->limit(300)
            ->get();

        if ($leads->isEmpty()) {
            return [];
        }

        $ids = $leads->modelKeys();
        $visited = array_flip(SiteVisit::query()->withoutGlobalScopes()->whereIn('lead_id', $ids)
            ->where('status', SiteVisitStatus::Done->value)->distinct()->pluck('lead_id')->all());
        $planned = array_flip(FollowUp::query()->withoutGlobalScopes()->whereIn('lead_id', $ids)
            ->where('status', FollowUpStatus::Pending->value)->distinct()->pluck('lead_id')->all());

        $out = [];

        foreach ($leads as $lead) {
            $found = self::assess($lead, isset($visited[$lead->id]), isset($planned[$lead->id]), $now);

            if ($found !== null) {
                $out[] = ['lead' => $lead, ...$found];
            }
        }

        usort($out, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($out, 0, $limit);
    }

    /**
     * What one lead needs now, if anything: the most pressing rule it meets.
     *
     * @return array{score: int, kind: string, reason: string, step: string}|null
     */
    public static function assess(Lead $lead, bool $visited, bool $planned, CarbonInterface $now): ?array
    {
        if (in_array($lead->status, [LeadStatus::Converted, LeadStatus::Lost], true)) {
            return null;
        }

        if ($lead->last_contacted_at === null && $lead->status === LeadStatus::New) {
            $minutes = (int) $lead->created_at->diffInMinutes($now);

            if ($minutes < 15) {
                return null;
            }

            return [
                'score' => 90 + min(9, intdiv($minutes, 60)),
                'kind' => 'call',
                'reason' => "New {$lead->source->label()} lead, not called yet. It came in ".self::ago($minutes).'.',
                'step' => 'Call them now, while the enquiry is fresh in their mind.',
            ];
        }

        $quiet = (int) ($lead->last_contacted_at ?? $lead->created_at)->diffInDays($now);
        $rating = $lead->rating;
        $found = [];

        if ($lead->status === LeadStatus::Negotiation && $quiet >= 2) {
            $found[] = [85 + min(10, $quiet), 'call', 'In negotiation and quiet for '.self::days($quiet).'.', 'Call to settle the price and ask for the token amount.'];
        }

        if ($rating === LeadRating::Hot && $quiet >= 2) {
            $found[] = $visited
                ? [80 + min(10, $quiet), 'call', 'Hot lead who has seen the site, no contact for '.self::days($quiet).'.', 'Call to talk price and the payment plan.']
                : [80 + min(10, $quiet), 'visit', 'Hot lead, no contact for '.self::days($quiet).'.', 'Invite them to see the site this week.'];
        }

        if (($visited || $lead->status === LeadStatus::SiteVisit) && $quiet >= 3) {
            $found[] = [70 + min(10, $quiet), 'price_list', 'Saw the site, no contact for '.self::days($quiet).' since.', 'Ask what they thought and send the latest price list.'];
        }

        if (in_array($rating, [LeadRating::Hot, LeadRating::Warm], true) && ! $planned) {
            $found[] = [60, 'follow_up', ($rating === LeadRating::Hot ? 'Hot' : 'Warm').' lead with no follow-up planned.', "Plan the next call so they don't go cold."];
        }

        if ($rating === LeadRating::Warm && $quiet >= 7) {
            $found[] = [50 + min(14, $quiet), 'price_list', 'Warm lead going cold: no contact for '.self::days($quiet).'.', 'Send the latest price list with a short personal note.'];
        }

        if ($quiet >= 10) {
            $found[] = [40 + min(10, intdiv($quiet, 3)), 'call', 'No contact for '.self::days($quiet).'.', 'Check in: are they still looking?'];
        }

        if ($found === []) {
            return null;
        }

        usort($found, fn (array $a, array $b): int => $b[0] <=> $a[0]);
        [$score, $kind, $reason, $step] = $found[0];

        return ['score' => $score, 'kind' => $kind, 'reason' => $reason, 'step' => $step];
    }

    private static function days(int $n): string
    {
        return $n === 1 ? '1 day' : "{$n} days";
    }

    private static function ago(int $minutes): string
    {
        return match (true) {
            $minutes < 60 => "{$minutes} minutes ago",
            $minutes < 120 => 'an hour ago',
            $minutes < 1440 => intdiv($minutes, 60).' hours ago',
            $minutes < 2880 => 'yesterday',
            default => intdiv($minutes, 1440).' days ago',
        };
    }
}
