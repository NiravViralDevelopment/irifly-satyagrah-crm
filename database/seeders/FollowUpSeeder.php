<?php

namespace Database\Seeders;

use App\Enums\FollowUpOutcome;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\LeadStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample follow-ups: one for each open lead's next follow-up, a few done ones
 * with outcomes, and some with customers. Safe to run again.
 */
class FollowUpSeeder extends Seeder
{
    private const NOTES = [
        'Share the revised price list',
        'Confirm Sunday site visit with family',
        'Send floor plans on WhatsApp',
        'Ask about home loan approval',
        'Discuss parking and maintenance charges',
    ];

    public function run(Company $company, User $owner): void
    {
        $leads = Lead::withoutGlobalScopes()->where('company_id', $company->id)->whereNull('deleted_at')->get();

        foreach ($leads as $i => $lead) {
            $open = ! in_array($lead->status, [LeadStatus::Converted, LeadStatus::Lost], true);
            $hasPending = FollowUp::withoutGlobalScopes()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)->exists();

            if ($open && $lead->next_follow_up_at !== null && ! $hasPending) {
                $this->make($company, $lead->assigned_to ?? $owner->id, $owner, [
                    'lead_id' => $lead->id,
                    'project_id' => $lead->project_id,
                    'type' => $i % 4 === 1 ? FollowUpType::WhatsApp : ($i % 7 === 3 ? FollowUpType::Meeting : FollowUpType::Call),
                    'due_at' => $lead->next_follow_up_at,
                    'notes' => self::NOTES[$i % count(self::NOTES)],
                ]);
            }

            // History: a done follow-up on every third lead that has been contacted.
            if ($lead->status !== LeadStatus::New && $i % 3 === 0 && ! FollowUp::withoutGlobalScopes()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Done)->exists()) {
                $done = now()->subDays(2 + $i % 9)->setTime(11 + $i % 6, 0);
                $outcome = [FollowUpOutcome::Interested, FollowUpOutcome::CallBack, FollowUpOutcome::Spoke, FollowUpOutcome::NotReachable][$i % 4];

                $this->make($company, $lead->assigned_to ?? $owner->id, $owner, [
                    'lead_id' => $lead->id,
                    'project_id' => $lead->project_id,
                    'type' => FollowUpType::Call,
                    'due_at' => $done,
                    'status' => FollowUpStatus::Done,
                    'outcome' => $outcome,
                    'result' => $outcome === FollowUpOutcome::NotReachable ? 'Phone switched off' : 'Spoke about budget and preferred floor',
                    'completed_at' => $done->copy()->addMinutes(20),
                    'completed_by' => $lead->assigned_to ?? $owner->id,
                ]);
            }
        }

        $customers = Customer::withoutGlobalScopes()->where('company_id', $company->id)->whereNull('deleted_at')->orderBy('id')->limit(4)->get();

        foreach ($customers as $i => $customer) {
            if (FollowUp::withoutGlobalScopes()->where('customer_id', $customer->id)->exists()) {
                continue;
            }

            $this->make($company, $customer->assigned_to ?? $owner->id, $owner, [
                'customer_id' => $customer->id,
                'type' => $i % 2 === 0 ? FollowUpType::Call : FollowUpType::WhatsApp,
                'due_at' => now()->addDays($i - 1)->setTime(10 + $i * 2, 30),
                'notes' => ['Check if the loan sanction letter came', 'Share new listings that match', 'Collect the token amount details', 'Invite to the weekend site visit'][$i],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function make(Company $company, int $assignee, User $owner, array $attributes): void
    {
        (new FollowUp)->forceFill([
            'company_id' => $company->id,
            'status' => FollowUpStatus::Pending,
            'assigned_to' => $assignee,
            'created_by' => $owner->id,
            ...$attributes,
        ])->save();
    }
}
