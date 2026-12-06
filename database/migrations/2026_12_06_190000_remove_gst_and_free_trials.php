<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Irifly does not charge GST and has no free trials. Groups on a trial become
 * paying groups whose period ends when the trial would have; GST fields go.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('companies')->where('status', 'trial')->orderBy('id')->each(function ($company): void {
            DB::table('companies')->where('id', $company->id)->update([
                'status' => 'active',
                'current_period_ends_at' => $company->current_period_ends_at ?? $company->trial_ends_at,
            ]);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['trial_ends_at', 'gstin']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['gst_percent', 'gst_amount']);
        });

        DB::table('platform_settings')->whereIn('key', ['gst_percent', 'business_gstin', 'trial_days', 'trial_plan'])->delete();
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('gstin', 15)->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('gst_percent', 5, 2)->default(0);
            $table->unsignedBigInteger('gst_amount')->default(0);
        });
    }
};
