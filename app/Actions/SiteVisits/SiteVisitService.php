<?php

namespace App\Actions\SiteVisits;

use App\Actions\FollowUps\FollowUpService;
use App\Actions\Leads\ChangeLeadStatus;
use App\Actions\Leads\RateLead;
use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\LeadRating;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Enums\VisitInterest;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use App\Support\CurrentProject;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Schedule, move, record and call off site visits, writing each step to the
 * lead's or customer's timeline. A lead that has visited moves to the
 * "Site visit" stage unless it is already further along.
 */
final class SiteVisitService
{
    /** Lead stages that a completed visit moves forward. */
    private const BEFORE_VISIT = [LeadStatus::New, LeadStatus::Contacted, LeadStatus::Interested];

    /** Days until the call after a visit, by how keen they were. Not interested: no call. */
    public const FOLLOW_UP_DAYS = ['hot' => 1, 'warm' => 3, 'cold' => 7];

    /** The planned call's time of day, in the group's time zone. */
    private const FOLLOW_UP_HOUR = 11;

    public function __construct(
        private ChangeLeadStatus $leadStatus,
        private RateLead $rate,
        private FollowUpService $followUps,
        private WhatsAppService $whatsapp,
    ) {}

    /**
     * @param  array{property_id?: int|null, assigned_to?: int|null, visitors?: int|null, pickup?: bool, notes?: string|null}  $details
     */
    public function schedule(Lead|Customer $subject, CarbonInterface $at, User $by, array $details = []): SiteVisit
    {
        $visit = DB::transaction(function () use ($subject, $at, $by, $details): SiteVisit {
            $property = isset($details['property_id']) ? Property::query()->find($details['property_id']) : null;

            $visit = new SiteVisit([
                'scheduled_at' => $at,
                'status' => SiteVisitStatus::Scheduled,
                'visitors' => $details['visitors'] ?? null,
                'pickup' => (bool) ($details['pickup'] ?? false),
                'notes' => $details['notes'] ?? null,
            ]);
            $visit->forceFill([
                'company_id' => $subject->company_id,
                'project_id' => $property->project_id ?? $subject->project_id ?? CurrentProject::id(),
                'lead_id' => $subject instanceof Lead ? $subject->id : null,
                'customer_id' => $subject instanceof Customer ? $subject->id : null,
                'property_id' => $property?->id,
                'assigned_to' => $this->assignee($subject, $by, $details['assigned_to'] ?? null),
                'created_by' => $by->id,
            ])->save();

            $this->log($visit, $by, scheduled: true);

            return $visit;
        });

        $this->whatsapp->visitBooked($visit);

        return $visit;
    }

    /**
     * @param  array{property_id?: int|null, assigned_to?: int|null, visitors?: int|null, pickup?: bool, notes?: string|null}  $details
     */
    public function reschedule(SiteVisit $visit, CarbonInterface $at, User $by, array $details = []): SiteVisit
    {
        $this->ensureScheduled($visit);

        $moved = ! $visit->scheduled_at->equalTo($at);

        DB::transaction(function () use ($visit, $at, $by, $details, $moved): void {
            $visit->scheduled_at = $at;

            if (array_key_exists('property_id', $details)) {
                $property = $details['property_id'] !== null ? Property::query()->find($details['property_id']) : null;
                $visit->property_id = $property?->id;

                if ($property?->project_id !== null) {
                    $visit->project_id = $property->project_id;
                }
            }

            foreach (['visitors', 'notes'] as $field) {
                if (array_key_exists($field, $details)) {
                    $visit->setAttribute($field, $details[$field]);
                }
            }

            if (array_key_exists('pickup', $details)) {
                $visit->pickup = (bool) $details['pickup'];
            }

            if (array_key_exists('assigned_to', $details) && $by->canManageLeads() && $details['assigned_to'] !== null) {
                $visit->assigned_to = $details['assigned_to'];
            }

            $visit->save();

            if ($moved) {
                $this->log($visit, $by, scheduled: true, rescheduled: true);
            }
        });

        // A new time means a new confirmation, and tomorrow's reminder goes out again.
        if ($moved) {
            $this->whatsapp->visitBooked($visit);
        }

        return $visit;
    }

    /**
     * They came. Record how keen they were and what they said, rate the lead
     * from it, and plan the next call unless one is already planned.
     */
    public function complete(SiteVisit $visit, User $by, ?VisitInterest $interest, ?string $feedback, bool $planFollowUp = true): SiteVisit
    {
        $this->ensureScheduled($visit);

        return DB::transaction(function () use ($visit, $by, $interest, $feedback, $planFollowUp): SiteVisit {
            $visit->forceFill([
                'status' => SiteVisitStatus::Done,
                'interest' => $interest,
                'feedback' => $feedback,
                'completed_at' => now(),
                'completed_by' => $by->id,
                'feedback_token' => Str::random(40),
            ])->save();

            $this->log($visit, $by);
            $subject = $visit->subject();

            if ($subject instanceof Lead) {
                $subject->forceFill(['last_contacted_at' => now()])->save();

                if (in_array($subject->status, self::BEFORE_VISIT, true)) {
                    $this->leadStatus->handle($subject, LeadStatus::SiteVisit, $by);
                }

                if ($interest !== null) {
                    $this->rate->handle($subject, LeadRating::fromInterest($interest), $by, 'visit');
                }
            }

            if ($planFollowUp && $subject !== null && $interest !== null) {
                $this->planFollowUp($visit, $subject, $interest, $by);
            }

            return $visit;
        });
    }

    /** The customer's own word on the visit, from the feedback link. */
    public function recordFeedback(SiteVisit $visit, int $rating, ?string $comments): SiteVisit
    {
        return DB::transaction(function () use ($visit, $rating, $comments): SiteVisit {
            $visit->forceFill([
                'customer_rating' => max(1, min(5, $rating)),
                'customer_feedback' => $comments,
                'customer_feedback_at' => now(),
            ])->save();

            $subject = $visit->subject();
            $meta = ['rating' => $visit->customer_rating, 'visit_id' => $visit->id, 'where' => $visit->place()];

            match (true) {
                $subject instanceof Lead => $subject->log(ActivityType::VisitFeedback, null, $comments, $meta),
                $subject instanceof Customer => $subject->log(CustomerActivityType::VisitFeedback, null, $comments, $meta),
                default => null,
            };

            // Low marks from the customer are worth a manager's attention: the lead cools.
            if ($subject instanceof Lead && $visit->customer_rating <= 2 && $subject->rating !== LeadRating::Cold) {
                $this->rate->handle($subject, LeadRating::Cold, null, 'feedback');
            }

            return $visit;
        });
    }

    /** A call one, three or seven days after the visit, unless a later one is already planned. */
    private function planFollowUp(SiteVisit $visit, Lead|Customer $subject, VisitInterest $interest, User $by): void
    {
        $days = self::FOLLOW_UP_DAYS[$interest->value] ?? null;

        if ($days === null) {
            return;
        }

        $column = $subject instanceof Lead ? 'lead_id' : 'customer_id';
        $planned = FollowUp::query()->where($column, $subject->id)
            ->where('status', FollowUpStatus::Pending)
            ->where('due_at', '>=', now())
            ->exists();

        if ($planned) {
            return;
        }

        $timezone = $subject->company->timezone ?? 'Asia/Kolkata';
        $at = now($timezone)->addDays($days)->setTime(self::FOLLOW_UP_HOUR, 0)->utc();
        $where = $visit->place();

        $followUp = $this->followUps->schedule($subject, $at, $by, [
            'type' => FollowUpType::Call,
            'notes' => 'After the site visit'.($where !== null ? " to {$where}" : '').': '.mb_strtolower($interest->label()).'.',
            'assigned_to' => $visit->assigned_to ?? $subject->assigned_to ?? $by->id,
        ]);

        $visit->forceFill(['follow_up_id' => $followUp->id])->save();
    }

    /** They did not turn up, or the visit was called off. */
    public function close(SiteVisit $visit, User $by, SiteVisitStatus $status, ?string $reason): SiteVisit
    {
        $this->ensureScheduled($visit);

        if (! in_array($status, [SiteVisitStatus::NoShow, SiteVisitStatus::Cancelled], true)) {
            throw new InvalidArgumentException('Choose whether they did not come or the visit was cancelled.');
        }

        return DB::transaction(function () use ($visit, $by, $status, $reason): SiteVisit {
            $visit->forceFill([
                'status' => $status,
                'cancel_reason' => $reason,
                'completed_at' => now(),
                'completed_by' => $by->id,
            ])->save();

            if ($status === SiteVisitStatus::NoShow) {
                $this->log($visit, $by);
            }

            return $visit;
        });
    }

    private function log(SiteVisit $visit, User $by, bool $scheduled = false, bool $rescheduled = false): void
    {
        $subject = $visit->subject();
        $meta = array_filter([
            'where' => $visit->place(),
            'at' => $visit->scheduled_at->toIso8601String(),
            'rescheduled' => $rescheduled ?: null,
            'status' => $scheduled ? null : $visit->status->value,
            'interest' => $scheduled ? null : $visit->interest?->label(),
            'visit_id' => $visit->id,
        ], fn ($v): bool => $v !== null);
        $body = $scheduled ? $visit->notes : ($visit->feedback ?? $visit->cancel_reason);

        match (true) {
            $subject instanceof Lead => $subject->log($scheduled ? ActivityType::SiteVisitScheduled : ActivityType::SiteVisitDone, $by, $body, $meta),
            $subject instanceof Customer => $subject->log($scheduled ? CustomerActivityType::SiteVisitScheduled : CustomerActivityType::SiteVisitDone, $by, $body, $meta),
            default => null,
        };
    }

    /** Agents take their own visits; managers can hand one to a teammate. */
    private function assignee(Lead|Customer $subject, User $by, ?int $requested): int
    {
        if (! $by->canManageLeads()) {
            return $by->id;
        }

        return $requested ?? $subject->assigned_to ?? $by->id;
    }

    private function ensureScheduled(SiteVisit $visit): void
    {
        if ($visit->status !== SiteVisitStatus::Scheduled) {
            throw new InvalidArgumentException('This visit is already marked '.mb_strtolower($visit->status->label()).'.');
        }
    }
}
