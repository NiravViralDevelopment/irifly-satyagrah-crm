<?php

namespace App\Actions\Leads;

use App\Actions\FollowUps\FollowUpService;
use App\Enums\ActivityType;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Fold a duplicate lead into the one being kept. Everything attached to the
 * duplicate moves across (timeline, follow-ups, tasks, visits, documents,
 * calls, inquiries, bookings), blank details are filled from it, and the
 * duplicate is deleted. The kept lead's own details win where both have one.
 */
final class MergeLeads
{
    /** Tables whose rows point at a lead and should follow it. */
    private const CHILD_TABLES = [
        'lead_activities', 'follow_ups', 'tasks', 'site_visits', 'documents', 'calls', 'inquiries', 'bookings',
    ];

    /** Details copied from the duplicate when the kept lead has none. */
    private const FILL = [
        'email', 'interested_property', 'budget_from', 'budget_to', 'preferred_location', 'property_category',
        'property_id', 'project_id', 'customer_id', 'assigned_to', 'rating', 'rating_source', 'rating_set_at',
        'last_contacted_at', 'campaign_id', 'utm',
    ];

    public function handle(Lead $keep, Lead $duplicate, User $by): Lead
    {
        if ($keep->is($duplicate) || $keep->company_id !== $duplicate->company_id) {
            throw new InvalidArgumentException('Choose two different leads from your group.');
        }

        return DB::transaction(function () use ($keep, $duplicate, $by): Lead {
            foreach (self::CHILD_TABLES as $table) {
                DB::table($table)->where('lead_id', $duplicate->id)->update(['lead_id' => $keep->id]);
            }

            foreach (self::FILL as $field) {
                if (! array_key_exists($field, $keep->getAttributes())) {
                    continue;
                }

                if (blank($keep->getAttribute($field)) && filled($duplicate->getAttribute($field))) {
                    $keep->setAttribute($field, $duplicate->getAttribute($field));
                }
            }

            if (filled($duplicate->notes) && $duplicate->notes !== $keep->notes) {
                $keep->notes = trim(($keep->notes ?? '')."\n\nFrom the merged lead ({$duplicate->name}): ".$duplicate->notes);
            }

            // A duplicate that already became a customer makes the kept lead converted too.
            if ($duplicate->status === LeadStatus::Converted && $keep->status !== LeadStatus::Converted) {
                $keep->status = LeadStatus::Converted;
                $keep->converted_at = $duplicate->converted_at ?? now();
            }

            // The kept lead dates from whenever the person first got in touch.
            if ($duplicate->created_at->lt($keep->created_at)) {
                $keep->created_at = $duplicate->created_at;
            }

            $keep->save();
            FollowUpService::syncLeadNext($keep);

            $keep->log(ActivityType::Merged, $by, null, [
                'name' => $duplicate->name,
                'mobile' => $duplicate->mobile,
                'merged_id' => $duplicate->id,
            ]);

            $duplicate->delete();

            return $keep->refresh();
        });
    }
}
