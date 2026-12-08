<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sales and bookings moves down to the Starter plan, so every paying group can
 * record a sale. Only adds the module to plans that lack it; whatever else the
 * super admin has set on a plan stays as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        $plan = DB::table('plans')->where('code', 'starter')->first(['id', 'modules']);

        if ($plan === null) {
            return;
        }

        $modules = json_decode((string) $plan->modules, true) ?: [];

        if (! in_array('deals', $modules, true)) {
            $modules[] = 'deals';
            DB::table('plans')->where('id', $plan->id)->update([
                'modules' => json_encode(array_values($modules)),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $plan = DB::table('plans')->where('code', 'starter')->first(['id', 'modules']);

        if ($plan === null) {
            return;
        }

        $modules = array_values(array_filter(
            json_decode((string) $plan->modules, true) ?: [],
            fn (string $m): bool => $m !== 'deals',
        ));

        DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode($modules)]);
    }
};
