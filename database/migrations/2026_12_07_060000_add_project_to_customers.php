<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customers belong to a project, like leads and listings, so the project
 * switcher shows only that project's customers. Existing customers take the
 * project of their latest lead; the rest stay group-wide (no project).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->foreignId('project_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            $table->index(['company_id', 'project_id']);
        });

        DB::table('customers')->orderBy('id')->chunkById(500, function ($customers): void {
            foreach ($customers as $customer) {
                $projectId = DB::table('leads')
                    ->where('customer_id', $customer->id)
                    ->whereNotNull('project_id')
                    ->orderByDesc('id')
                    ->value('project_id');

                if ($projectId !== null) {
                    DB::table('customers')->where('id', $customer->id)->update(['project_id' => $projectId]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('project_id');
        });
    }
};
