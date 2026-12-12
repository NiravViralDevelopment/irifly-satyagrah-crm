<?php

namespace Database\Seeders\Demo;

use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Enums\VisitInterest;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * A fortnight of site visits: a few today and this weekend, some waiting to
 * be recorded, and past ones with how keen the visitor was.
 */
final class DemoSiteVisitSeeder
{
    /** days from today, hour, status, interest, visitors, pickup, note or feedback */
    private const VISITS = [
        [0, 11, SiteVisitStatus::Scheduled, null, 2, false, 'Show the 3 BHK sample flat first.'],
        [0, 16, SiteVisitStatus::Scheduled, null, 4, true, 'Coming with parents; pickup from Baner.'],
        [1, 10, SiteVisitStatus::Scheduled, null, 2, false, null],
        [2, 12, SiteVisitStatus::Scheduled, null, 3, false, 'Wants east-facing units only.'],
        [4, 11, SiteVisitStatus::Scheduled, null, 1, false, null],
        [6, 17, SiteVisitStatus::Scheduled, null, 2, true, 'Weekend visit after office hours.'],
        [-1, 15, SiteVisitStatus::Scheduled, null, 2, false, null],
        [-2, 11, SiteVisitStatus::Done, VisitInterest::Hot, 3, false, 'Liked the 12th floor. Asked for the payment plan to book this week.'],
        [-3, 12, SiteVisitStatus::Done, VisitInterest::Warm, 2, false, 'Happy with the layout; comparing with one more project.'],
        [-5, 16, SiteVisitStatus::Done, VisitInterest::Cold, 2, true, 'Budget is tight; may come back after their bonus.'],
        [-6, 11, SiteVisitStatus::NoShow, null, 2, false, 'Phone switched off. Call again on Monday.'],
        [-8, 10, SiteVisitStatus::Done, VisitInterest::Hot, 4, false, 'Whole family came. Token expected on Saturday.'],
        [-9, 15, SiteVisitStatus::Done, VisitInterest::NotInterested, 1, false, 'Wanted a ready-to-move flat.'],
        [-11, 12, SiteVisitStatus::Cancelled, null, 2, false, 'Travelling; will plan another date.'],
        [-13, 11, SiteVisitStatus::Done, VisitInterest::Warm, 2, false, 'Asked about car parking and maintenance charges.'],
    ];

    /**
     * @param  list<User>  $team
     */
    public function run(Company $company, User $owner, array $team): int
    {
        if (SiteVisit::query()->where('company_id', $company->id)->exists()) {
            return 0;
        }

        $tz = $company->timezone ?: 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->startOfDay();
        $people = $team === [] ? [$owner] : $team;

        $leads = Lead::query()->where('company_id', $company->id)
            ->whereIn('status', [LeadStatus::Interested, LeadStatus::SiteVisit, LeadStatus::Negotiation, LeadStatus::Contacted])
            ->orderByDesc('id')->limit(15)->get()->values();
        $units = Property::query()->where('company_id', $company->id)
            ->whereNotNull('project_id')->orderBy('id')->limit(10)->get()->values();

        if ($leads->isEmpty()) {
            return 0;
        }

        $added = 0;

        foreach (self::VISITS as $i => [$days, $hour, $status, $interest, $visitors, $pickup, $text]) {
            $lead = $leads->get($i % $leads->count());
            $unit = $units->isEmpty() || $i % 3 === 2 ? null : $units->get($i % $units->count());
            $at = $today->addDays($days)->setTime($hour, 0);
            $closed = $status !== SiteVisitStatus::Scheduled;

            $visit = new SiteVisit;
            $visit->forceFill([
                'company_id' => $company->id,
                'project_id' => $unit?->project_id ?? $lead?->project_id,
                'lead_id' => $lead?->id,
                'property_id' => $unit?->id,
                'scheduled_at' => $at->utc(),
                'status' => $status,
                'visitors' => $visitors,
                'pickup' => $pickup,
                'notes' => $closed ? null : $text,
                'interest' => $interest,
                'feedback' => $status === SiteVisitStatus::Done ? $text : null,
                'cancel_reason' => in_array($status, [SiteVisitStatus::NoShow, SiteVisitStatus::Cancelled], true) ? $text : null,
                'assigned_to' => $lead->assigned_to ?? $people[$i % count($people)]->id,
                'created_by' => $owner->id,
                'completed_by' => $closed ? ($lead->assigned_to ?? $owner->id) : null,
                'completed_at' => $closed ? $at->addHours(2)->utc() : null,
                'created_at' => $at->subDays(3)->utc(),
                'updated_at' => $closed ? $at->addHours(2)->utc() : $at->subDays(3)->utc(),
            ])->save();
            $added++;
        }

        return $added;
    }
}
