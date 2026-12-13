<?php

namespace App\Actions\Leads;

use App\Actions\Customers\CreateCustomerFromLead;
use App\Actions\FollowUps\FollowUpService;
use App\Enums\ActivityType;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Create or update a lead from validated form data, recording each change in the timeline.
 */
final class SaveLead
{
    public function __construct(
        private ChangeLeadStatus $changeStatus,
        private AssignLead $assign,
        private CreateCustomerFromLead $createCustomer,
        private FollowUpService $followUps,
        private AutoAssignLead $autoAssign,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated by LeadRequest (budgets in paise)
     */
    public function create(array $data, User $by, ActivityType $how = ActivityType::Created): Lead
    {
        return $this->createFor((int) $by->company_id, $data, $by, $how);
    }

    /**
     * Create a lead in a group, with or without a person behind it (a web
     * enquiry has nobody signed in).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $meta  extra detail for the first timeline entry
     */
    public function createFor(int $companyId, array $data, ?User $by, ActivityType $how = ActivityType::Created, ?string $body = null, array $meta = []): Lead
    {
        return DB::transaction(function () use ($companyId, $data, $by, $how, $body, $meta): Lead {
            $lead = new Lead;
            $lead->company_id = $companyId;
            $lead->created_by = $by?->id;
            $lead->fill($this->attributes($data));
            $lead->status = LeadStatus::from($data['status'] ?? LeadStatus::New->value);

            if ($lead->status === LeadStatus::Converted) {
                $lead->converted_at = now();
            }

            if ($lead->status === LeadStatus::Lost) {
                $lead->lost_reason = $data['lost_reason'] ?? null;
            }

            $lead->assigned_to = $data['assigned_to'] ?? ($by === null || $by->canManageLeads() ? null : $by->id);
            $lead->save();

            $lead->log($how, $by, $body, $meta);

            // Nobody chosen: the group's rotation, when it has one, picks someone.
            if ($lead->assigned_to === null) {
                $this->autoAssign->handle($lead);
            }

            if ($lead->next_follow_up_at !== null && $by !== null) {
                $this->followUps->setLeadNext($lead, $lead->next_follow_up_at, $by);
            }

            // A lead added or imported as converted is already a customer.
            if ($lead->status === LeadStatus::Converted && $by !== null) {
                $this->createCustomer->handle($lead, $by);
            }

            return $lead;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Lead $lead, array $data, User $by): Lead
    {
        return DB::transaction(function () use ($lead, $data, $by): Lead {
            $lead->fill($this->attributes($data));
            $changed = array_keys($lead->getDirty());
            $followUpChanged = in_array('next_follow_up_at', $changed, true);
            $lead->save();

            $fields = array_values(array_diff($changed, ['next_follow_up_at']));

            if ($fields !== []) {
                $lead->log(ActivityType::Updated, $by, null, ['fields' => $fields]);
            }

            if ($followUpChanged) {
                $this->followUps->setLeadNext($lead, $lead->next_follow_up_at, $by);
            }

            if ($followUpChanged && $lead->next_follow_up_at !== null) {
                $lead->log(ActivityType::FollowUpScheduled, $by, null, ['at' => $lead->next_follow_up_at->toIso8601String()]);
            }

            if (array_key_exists('status', $data)) {
                $this->changeStatus->handle($lead, LeadStatus::from($data['status']), $by, $data['lost_reason'] ?? null);
            }

            if (array_key_exists('assigned_to', $data) && $by->canManageLeads()) {
                $assignee = $data['assigned_to'] ? User::query()->teammatesOf($by)->find((int) $data['assigned_to']) : null;
                $this->assign->handle($lead, $assignee, $by);
            }

            return $lead->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $keys = [
            'name', 'mobile', 'email', 'interested_property', 'budget_from', 'budget_to',
            'preferred_location', 'property_category', 'source', 'next_follow_up_at', 'notes', 'property_id', 'project_id',
            'campaign_id', 'utm',
        ];

        $attributes = array_intersect_key($data, array_flip($keys));

        // A listing chosen without a description: describe the lead's interest with the listing.
        if (! empty($attributes['property_id']) && empty($attributes['interested_property'])) {
            $property = Property::query()->find((int) $attributes['property_id']);

            if ($property !== null) {
                $attributes['interested_property'] = $property->name;
                $attributes['property_category'] ??= $property->property_category;
                $attributes['preferred_location'] ??= $property->locality;
            }
        }

        // A lead for a listing in a project belongs to that project unless one was chosen.
        if (! empty($attributes['property_id']) && empty($attributes['project_id'])) {
            $projectId = Property::query()->whereKey($attributes['property_id'])->value('project_id');

            if ($projectId !== null) {
                $attributes['project_id'] = (int) $projectId;
            }
        }

        if (isset($attributes['next_follow_up_at']) && ! $attributes['next_follow_up_at'] instanceof CarbonInterface) {
            $attributes['next_follow_up_at'] = Carbon::parse($attributes['next_follow_up_at']);
        }

        return $attributes;
    }
}
