<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cloud telephony is on the Business and Enterprise plans. Only adds the module
 * where it is missing, so anything else set on a plan in the admin console stays.
 */
return new class extends Migration
{
    private const MODULE = 'telephony';

    private const PLANS = ['business', 'enterprise'];

    public function up(): void
    {
        foreach (DB::table('plans')->whereIn('code', self::PLANS)->get(['id', 'modules']) as $plan) {
            $modules = json_decode((string) $plan->modules, true) ?: [];

            if (! in_array(self::MODULE, $modules, true)) {
                $modules[] = self::MODULE;
                DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode(array_values($modules))]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('plans')->whereIn('code', self::PLANS)->get(['id', 'modules']) as $plan) {
            $modules = array_values(array_diff(json_decode((string) $plan->modules, true) ?: [], [self::MODULE]));
            DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode($modules)]);
        }
    }
};
