<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Construction management is taken off the product. Drops its tables (site
 * progress, contractors, labour, site expenses, materials, stock and purchase
 * orders) and removes "construction" from every plan and from any group's
 * module switches. Nothing else is touched.
 *
 * There is no way back: the tables and what was in them are gone.
 */
return new class extends Migration
{
    private const MODULE = 'construction';

    /** Children before the tables they point at. */
    private const TABLES = [
        'stock_movements',
        'purchase_order_items',
        'purchase_orders',
        'materials',
        'site_expenses',
        'labour_entries',
        'quality_inspections',
        'milestone_updates',
        'construction_milestones',
        'construction_parties',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();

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
        // The module's code is gone too, so there is nothing to bring back.
    }
};
