<?php

namespace App\Actions\Inquiries;

use App\Enums\InquiryActivityType;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Edit an inquiry's details. The contact's mobile number stays as received. */
final class SaveInquiry
{
    public const FIELDS = [
        'name', 'email', 'channel', 'received_at', 'message', 'property_id', 'intent', 'property_category',
        'property_type', 'bedrooms', 'budget_from', 'budget_to', 'locations', 'project_id',
    ];

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Inquiry $inquiry, array $data, User $by): Inquiry
    {
        // Left blank on the form: keep the time it was received.
        if (empty($data['received_at'])) {
            unset($data['received_at']);
        }

        return DB::transaction(function () use ($inquiry, $data, $by): Inquiry {
            $inquiry->fill(array_intersect_key($data, array_flip(self::FIELDS)));
            $changed = array_keys($inquiry->getDirty());
            $inquiry->save();

            if ($changed !== []) {
                $inquiry->log(InquiryActivityType::Updated, $by, null, ['fields' => $changed]);
            }

            $assignTo = isset($data['assigned_to']) ? (int) $data['assigned_to'] : null;

            if (array_key_exists('assigned_to', $data) && $by->canManageLeads() && $inquiry->assigned_to !== $assignTo) {
                $assignee = $assignTo ? User::query()->teammatesOf($by)->find((int) $assignTo) : null;
                $inquiry->forceFill(['assigned_to' => $assignee?->id])->save();
                $inquiry->log(InquiryActivityType::Assigned, $by, null, ['to' => $assignee?->name, 'to_id' => $assignee?->id]);
            }

            return $inquiry->refresh();
        });
    }
}
