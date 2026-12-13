<?php

namespace App\Actions\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\LeadAssignmentSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Give a new, unassigned lead to the next person in the group's rotation.
 * People whose accounts are off, who cannot see the lead's project, or who
 * already hold the most open leads allowed are skipped. Nobody eligible: the
 * lead stays unassigned for a manager to hand out.
 */
final class AutoAssignLead
{
    public function __construct(private AssignLead $assign) {}

    public function handle(Lead $lead): ?User
    {
        if ($lead->assigned_to !== null) {
            return null;
        }

        return DB::transaction(function () use ($lead): ?User {
            $setting = LeadAssignmentSetting::query()->withoutGlobalScopes()
                ->where('company_id', $lead->company_id)
                ->lockForUpdate()
                ->first();

            if ($setting === null || ! $setting->enabled || $setting->userIds() === []) {
                return null;
            }

            $next = self::next($setting, $lead);

            if ($next === null) {
                return null;
            }

            $this->assign->handle($lead, $next, null, auto: true);
            $setting->forceFill(['last_user_id' => $next->id])->save();

            return $next;
        });
    }

    /** Who would get the lead next, without giving it to them. */
    public static function next(LeadAssignmentSetting $setting, ?Lead $lead = null): ?User
    {
        $people = self::eligible($setting, $lead);

        if ($people === []) {
            return null;
        }

        // Round-robin: the first person after the last one given a lead, wrapping round.
        foreach ($people as $person) {
            if ($setting->last_user_id === null || $person->id > $setting->last_user_id) {
                return $person;
            }
        }

        return $people[0];
    }

    /**
     * The chosen people who can take a lead now, in a fixed order.
     *
     * @return list<User>
     */
    public static function eligible(LeadAssignmentSetting $setting, ?Lead $lead = null): array
    {
        $people = User::query()
            ->where('company_id', $setting->company_id)
            ->where('is_active', true)
            ->whereIn('id', $setting->userIds())
            ->orderBy('id')
            ->get();

        $open = $setting->max_open_leads !== null ? self::openCounts($setting->company_id) : [];

        return array_values($people->filter(function (User $u) use ($lead, $setting, $open): bool {
            if ($lead !== null && ! $lead->isInProjectsOf($u)) {
                return false;
            }

            return $setting->max_open_leads === null || ($open[$u->id] ?? 0) < $setting->max_open_leads;
        })->all());
    }

    /**
     * Open leads held by each person in the group.
     *
     * @return array<int, int>
     */
    public static function openCounts(int $companyId): array
    {
        return Lead::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->whereNotNull('assigned_to')
            ->whereNotIn('status', [LeadStatus::Converted, LeadStatus::Lost])
            ->groupBy('assigned_to')
            ->selectRaw('assigned_to, count(*) as n')
            ->pluck('n', 'assigned_to')
            ->map(fn ($n): int => (int) $n)
            ->all();
    }
}
