<?php

namespace App\Actions\FollowUps;

use App\Actions\Inquiries\ChangeInquiryStatus;
use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\FollowUpOutcome;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\User;
use App\Support\CurrentProject;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Schedule, reschedule, complete and cancel follow-ups, writing each step to
 * the lead's, customer's or inquiry's timeline. A lead's "next follow-up" is
 * always its earliest pending follow-up.
 */
final class FollowUpService
{
    public function __construct(private ChangeInquiryStatus $inquiryStatus) {}

    /**
     * @param  array{type?: string|FollowUpType|null, notes?: string|null, assigned_to?: int|null}  $details
     */
    public function schedule(Lead|Customer|Inquiry $subject, CarbonInterface $at, User $by, array $details = [], bool $log = true): FollowUp
    {
        return DB::transaction(function () use ($subject, $at, $by, $details, $log): FollowUp {
            $type = $details['type'] ?? null;
            $type = $type instanceof FollowUpType ? $type : (FollowUpType::tryFrom((string) $type) ?? FollowUpType::Call);

            $followUp = new FollowUp([
                'type' => $type,
                'due_at' => $at,
                'status' => FollowUpStatus::Pending,
                'notes' => $details['notes'] ?? null,
            ]);
            $followUp->forceFill([
                'company_id' => $subject->company_id,
                'project_id' => $subject->project_id ?? ($subject instanceof Customer ? CurrentProject::id() : null),
                'lead_id' => $subject instanceof Lead ? $subject->id : null,
                'customer_id' => $subject instanceof Customer ? $subject->id : null,
                'inquiry_id' => $subject instanceof Inquiry ? $subject->id : null,
                'assigned_to' => $this->assignee($subject, $by, $details['assigned_to'] ?? null),
                'created_by' => $by->id,
            ])->save();

            if ($log) {
                $this->logScheduled($followUp, $by);
            }

            $this->syncLead($followUp);

            return $followUp;
        });
    }

    /**
     * @param  array{type?: string|null, notes?: string|null, assigned_to?: int|null}  $details
     */
    public function reschedule(FollowUp $followUp, CarbonInterface $at, User $by, array $details = []): FollowUp
    {
        $this->ensurePending($followUp);

        return DB::transaction(function () use ($followUp, $at, $by, $details): FollowUp {
            $moved = ! $followUp->due_at->equalTo($at);
            $followUp->due_at = $at;

            if (! empty($details['type'])) {
                $followUp->type = FollowUpType::from($details['type']);
            }

            if (array_key_exists('notes', $details)) {
                $followUp->notes = $details['notes'];
            }

            if (array_key_exists('assigned_to', $details) && $by->canManageLeads()) {
                $followUp->assigned_to = $details['assigned_to'] ?? $followUp->assigned_to;
            }

            $followUp->save();

            if ($moved) {
                $this->logScheduled($followUp, $by, rescheduled: true);
            }

            $this->syncLead($followUp);

            return $followUp;
        });
    }

    /**
     * Mark a follow-up done with what happened, and optionally plan the next one.
     */
    public function complete(
        FollowUp $followUp,
        User $by,
        ?FollowUpOutcome $outcome = null,
        ?string $result = null,
        ?CarbonInterface $next = null,
        ?string $nextType = null,
    ): FollowUp {
        $this->ensurePending($followUp);

        return DB::transaction(function () use ($followUp, $by, $outcome, $result, $next, $nextType): FollowUp {
            $followUp->forceFill([
                'status' => FollowUpStatus::Done,
                'outcome' => $outcome,
                'result' => $result,
                'completed_at' => now(),
                'completed_by' => $by->id,
            ])->save();

            $subject = $followUp->subject();
            $meta = array_filter([
                'type' => $followUp->type->label(),
                'outcome' => $outcome?->label(),
            ]);

            match (true) {
                $subject instanceof Lead => $subject->log(ActivityType::FollowUpDone, $by, $result, $meta),
                $subject instanceof Customer => $subject->log(CustomerActivityType::FollowUpDone, $by, $result, $meta),
                $subject instanceof Inquiry => $subject->log(InquiryActivityType::FollowUpDone, $by, $result, $meta),
                default => null,
            };

            if ($subject instanceof Lead) {
                $subject->forceFill(['last_contacted_at' => now()])->save();
            }

            // Getting back to someone who asked counts as the inquiry's first reply.
            if ($subject instanceof Inquiry && $subject->status === InquiryStatus::New) {
                $this->inquiryStatus->handle($subject, InquiryStatus::InProgress, $by);
            }

            if ($next !== null && $subject !== null) {
                $this->schedule($subject, $next, $by, [
                    'type' => $nextType ?? $followUp->type->value,
                    'assigned_to' => $followUp->assigned_to,
                ]);
            }

            $this->syncLead($followUp);

            return $followUp;
        });
    }

    public function cancel(FollowUp $followUp): FollowUp
    {
        $this->ensurePending($followUp);
        $followUp->forceFill(['status' => FollowUpStatus::Cancelled])->save();
        $this->syncLead($followUp);

        return $followUp;
    }

    /**
     * The lead form and the lead page's follow-up box set one "next follow-up":
     * move the earliest pending one, add one, or with null cancel the earliest.
     * The lead's timeline is written by the caller.
     */
    public function setLeadNext(Lead $lead, ?CarbonInterface $at, User $by): void
    {
        $pending = FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)->orderBy('due_at')->first();

        if ($at === null) {
            $pending?->forceFill(['status' => FollowUpStatus::Cancelled])->save();
        } elseif ($pending !== null) {
            $pending->forceFill(['due_at' => $at])->save();
        } else {
            $this->schedule($lead, $at, $by, log: false);
        }

        self::syncLeadNext($lead);
    }

    /** "Mark follow-up done" on the lead page: the earliest pending one, or a record of a contact made without one. */
    public function completeLeadCurrent(Lead $lead, User $by, ?string $note): void
    {
        $pending = FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)->orderBy('due_at')->first();

        if ($pending === null) {
            $pending = $this->schedule($lead, now(), $by, log: false);
        }

        $pending->forceFill([
            'status' => FollowUpStatus::Done,
            'result' => $note,
            'completed_at' => now(),
            'completed_by' => $by->id,
        ])->save();

        self::syncLeadNext($lead);
    }

    /** A lead marked lost has nothing left to follow up. */
    public static function closeForLead(Lead $lead): void
    {
        FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)
            ->update(['status' => FollowUpStatus::Cancelled->value, 'updated_at' => now()]);
    }

    /** Keep the lead's "next follow-up" equal to its earliest pending follow-up. */
    public static function syncLeadNext(Lead $lead): void
    {
        $next = FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)->min('due_at');
        $current = $lead->next_follow_up_at?->toDateTimeString();
        $nextString = $next === null ? null : Carbon::parse($next)->toDateTimeString();

        if ($current !== $nextString) {
            $lead->forceFill(['next_follow_up_at' => $next])->saveQuietly();
        }
    }

    private function syncLead(FollowUp $followUp): void
    {
        if ($followUp->lead_id !== null && ($lead = Lead::query()->find($followUp->lead_id)) !== null) {
            self::syncLeadNext($lead);
        }
    }

    private function logScheduled(FollowUp $followUp, User $by, bool $rescheduled = false): void
    {
        $subject = $followUp->subject();
        $meta = ['at' => $followUp->due_at->toIso8601String(), 'type' => $followUp->type->label()] + ($rescheduled ? ['rescheduled' => true] : []);

        match (true) {
            $subject instanceof Lead => $subject->log(ActivityType::FollowUpScheduled, $by, $followUp->notes, $meta),
            $subject instanceof Customer => $subject->log(CustomerActivityType::FollowUpScheduled, $by, $followUp->notes, $meta),
            $subject instanceof Inquiry => $subject->log(InquiryActivityType::FollowUpScheduled, $by, $followUp->notes, $meta),
            default => null,
        };
    }

    /** Agents follow up themselves; managers can hand a follow-up to a teammate. */
    private function assignee(Lead|Customer|Inquiry $subject, User $by, ?int $requested): int
    {
        if (! $by->canManageLeads()) {
            return $by->id;
        }

        return $requested ?? $subject->assigned_to ?? $by->id;
    }

    private function ensurePending(FollowUp $followUp): void
    {
        if ($followUp->status !== FollowUpStatus::Pending) {
            throw new InvalidArgumentException('This follow-up is already '.mb_strtolower($followUp->status->label()).'.');
        }
    }
}
