<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A unit's own number inside its project (12, P2324), separate from the
 * listing's name. Units already created from a project take their name as
 * their number.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->string('unit_number', 30)->nullable()->after('name');
            $table->index(['project_id', 'unit_number']);
        });

        $projects = DB::table('projects')->whereNotNull('unit_type')->pluck('id');

        DB::table('properties')
            ->whereIn('project_id', $projects)
            ->whereRaw('length(name) <= 30')
            ->update(['unit_number' => DB::raw('name')]);
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropIndex(['project_id', 'unit_number']);
            $table->dropColumn('unit_number');
        });
    }
};
