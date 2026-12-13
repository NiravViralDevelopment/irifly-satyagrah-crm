<?php

namespace App\Actions\Leads;

use App\Enums\ActivityType;
use App\Models\Lead;
use App\Models\User;
use InvalidArgumentException;

final class AssignLead
{
    /**
     * Assign a lead to a teammate, or unassign it with null. $by is null when
     * the group's rotation hands the lead out.
     */
    public function handle(Lead $lead, ?User $assignee, ?User $by, bool $auto = false): Lead
    {
        if ($assignee !== null && $assignee->company_id !== $lead->company_id) {
            throw new InvalidArgumentException('A lead can only be assigned within its own company.');
        }

        if ($lead->assigned_to === $assignee?->id) {
            return $lead;
        }

        $lead->assigned_to = $assignee?->id;
        $lead->save();

        $lead->log(ActivityType::Assigned, $by, null, array_filter([
            'to' => $assignee?->name,
            'to_id' => $assignee?->id,
            'auto' => $auto ?: null,
        ], fn ($v): bool => $v !== null));

        return $lead;
    }
}
