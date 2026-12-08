<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Construction management is an Enterprise feature. Only adds the module where
 * it is missing, so anything else set on a plan in the admin console stays.
 */
return new class extends Migration
{
    private const MODULE = 'construction';

    public function up(): void
    {
        $plan = DB::table('plans')->where('code', 'enterprise')->first(['id', 'modules']);

        if ($plan === null) {
            return;
        }

        $modules = json_decode((string) $plan->modules, true) ?: [];

        if (! in_array(self::MODULE, $modules, true)) {
            $modules[] = self::MODULE;
            DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode(array_values($modules))]);
        }
    }

    public function down(): void
    {
        $plan = DB::table('plans')->where('code', 'enterprise')->first(['id', 'modules']);

        if ($plan !== null) {
            $modules = array_values(array_diff(json_decode((string) $plan->modules, true) ?: [], [self::MODULE]));
            DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode($modules)]);
        }
    }
};
