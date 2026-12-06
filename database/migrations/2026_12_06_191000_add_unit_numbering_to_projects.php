<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a project sells (flats, houses, shops...) and how its units are
 * numbered, so "Add units" later continues the same way.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('unit_type', 30)->nullable()->after('type');
            $table->string('unit_scheme', 10)->nullable()->after('unit_type')->comment('sequence or floor');
            $table->string('unit_prefix', 10)->nullable()->after('unit_scheme');
            $table->unsignedTinyInteger('unit_digits')->nullable()->after('unit_prefix');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['unit_type', 'unit_scheme', 'unit_prefix', 'unit_digits']);
        });
    }
};
