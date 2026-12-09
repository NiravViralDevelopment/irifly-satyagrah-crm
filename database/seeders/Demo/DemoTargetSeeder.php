<?php

namespace Database\Seeders\Demo;

use App\Models\Company;
use App\Models\SalesTarget;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Monthly targets for each person on the sales team, this month and the two
 * before it, so the sales overview has something to measure against.
 */
final class DemoTargetSeeder
{
    /**
     * @param  list<User>  $team
     */
    public function run(Company $company, User $owner, array $team): int
    {
        if ($team === [] || SalesTarget::query()->where('company_id', $company->id)->exists()) {
            return 0;
        }

        $month = CarbonImmutable::now($company->timezone ?: 'Asia/Kolkata')->startOfMonth();
        $added = 0;

        foreach ([0, 1, 2] as $back) {
            foreach ($team as $n => $person) {
                $target = new SalesTarget;
                $target->forceFill([
                    'company_id' => $company->id,
                    'user_id' => $person->id,
                    'month' => $month->subMonths($back)->toDateString(),
                    // ₹2 Cr to ₹3.5 Cr a month, and one or two units.
                    'target_value' => (2_00_00_000 + 50_00_000 * (($n + $back) % 4)) * 100,
                    'target_units' => 1 + ($n + $back) % 2,
                    'created_by' => $owner->id,
                ])->save();
                $added++;
            }
        }

        return $added;
    }
}
