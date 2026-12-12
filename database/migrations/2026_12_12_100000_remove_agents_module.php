<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Agent management is taken off the product for now. Removes "agents" from
 * every plan and from any group's module switches. Nothing else is touched.
 */
return new class extends Migration
{
    private const MODULE = 'agents';

    public function up(): void
    {
        foreach (DB::table('plans')->get(['id', 'modules']) as $plan) {
            $modules = json_decode((string) $plan->modules, true) ?: [];

            if (in_array(self::MODULE, $modules, true)) {
                DB::table('plans')->where('id', $plan->id)
                    ->update(['modules' => json_encode(array_values(array_diff($modules, [self::MODULE])))]);
            }
        }

        DB::table('companies')->whereNotNull('module_overrides')
            ->chunkById(200, function ($companies): void {
                foreach ($companies as $company) {
                    $overrides = json_decode((string) $company->module_overrides, true);

                    if (is_array($overrides) && array_key_exists(self::MODULE, $overrides)) {
                        unset($overrides[self::MODULE]);
                        DB::table('companies')->where('id', $company->id)
                            ->update(['module_overrides' => $overrides === [] ? null : json_encode($overrides)]);
                    }
                }
            });
    }

    public function down(): void
    {
        foreach (['business', 'enterprise'] as $code) {
            $plan = DB::table('plans')->where('code', $code)->first(['id', 'modules']);

            if ($plan !== null) {
                $modules = json_decode((string) $plan->modules, true) ?: [];

                if (! in_array(self::MODULE, $modules, true)) {
                    $modules[] = self::MODULE;
                    DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode(array_values($modules))]);
                }
            }
        }
    }
};
