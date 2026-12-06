<?php

namespace App\Actions\Leads;

use App\Actions\Customers\CreateCustomerFromLead;
use App\Actions\FollowUps\FollowUpService;
use App\Enums\ActivityType;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;

final class ChangeLeadStatus
{
    public function __construct(private CreateCustomerFromLead $createCustomer) {}

    /**
     * Move a lead to a new pipeline status. Converted stamps the time and gives
     * the lead a customer profile; Lost records the reason and clears the next follow-up.
     */
    public function handle(Lead $lead, LeadStatus $status, User $by, ?string $lostReason = null): Lead
    {
        $from = $lead->status;

        if ($from === $status) {
            return $lead;
        }

        $lead->status = $status;
        $lead->converted_at = $status === LeadStatus::Converted ? now() : null;
        $lead->lost_reason = $status === LeadStatus::Lost ? $lostReason : null;

        if ($status === LeadStatus::Lost) {
            $lead->next_follow_up_at = null;
        }

        if ($from === LeadStatus::New && $status !== LeadStatus::Lost) {
            $lead->last_contacted_at ??= now();
        }

        $lead->save();

        if ($status === LeadStatus::Lost) {
            FollowUpService::closeForLead($lead);
        }

        $lead->log(
            ActivityType::StatusChanged,
            $by,
            $status === LeadStatus::Lost ? $lostReason : null,
            ['from' => $from?->value, 'to' => $status->value],
        );

        if ($status === LeadStatus::Converted && $lead->customer_id === null) {
            $this->createCustomer->handle($lead, $by);
        }

        return $lead;
    }
}
