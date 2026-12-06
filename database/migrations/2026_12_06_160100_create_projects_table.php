<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Projects (sites) inside a group: Bhavya Group runs Bhavya Villa and Bhavya
 * Bungalows. Leads, listings and inquiries can belong to a project, and people
 * can be limited to the projects they work on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('code', 20)->nullable();
            $table->string('type', 20)->default('residential');
            $table->string('status', 30)->default('under_construction');
            $table->string('locality', 150)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('rera_number', 60)->nullable();
            $table->unsignedInteger('total_units')->nullable();
            $table->date('possession_date')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'name']);
        });

        Schema::create('project_user', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'user_id']);
        });

        foreach (['leads', 'properties', 'inquiries'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->foreignId('project_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
                $table->index(['company_id', 'project_id'], "{$name}_company_project_index");
            });
        }
    }

    public function down(): void
    {
        foreach (['leads', 'properties', 'inquiries'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropIndex("{$name}_company_project_index");
                $table->dropConstrainedForeignId('project_id');
            });
        }

        Schema::dropIfExists('project_user');
        Schema::dropIfExists('projects');
    }
};
