<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Construction: who works on site, what stage the work has reached, how it was
 * checked, and what it cost. All new tables, so nothing already stored changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Contractors and material suppliers. One table: both are parties the
        // site deals with, and most firms are both.
        Schema::create('construction_parties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16)->comment('contractor or vendor');
            $table->string('name', 160);
            $table->string('trade', 80)->nullable()->comment('civil, plumbing, cement, steel');
            $table->string('contact_person', 120)->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('city', 80)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'kind', 'is_active']);
            $table->index(['company_id', 'name']);
        });

        // Stages of work on a project, each carrying its own percent complete.
        Schema::create('construction_milestones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('not_started');
            $table->unsignedTinyInteger('progress')->default(0)->comment('0 to 100');
            $table->unsignedTinyInteger('weight')->default(1)->comment('share of the project, for the overall figure');
            $table->date('planned_start')->nullable();
            $table->date('planned_end')->nullable();
            $table->date('actual_start')->nullable();
            $table->date('actual_end')->nullable();
            $table->foreignId('contractor_id')->nullable()->constrained('construction_parties')->nullOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'project_id', 'position']);
            $table->index(['company_id', 'status']);
            $table->index('planned_end');
        });

        // Each time someone reports progress on a milestone.
        Schema::create('milestone_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('milestone_id')->constrained('construction_milestones')->cascadeOnDelete();
            $table->date('reported_on');
            $table->unsignedTinyInteger('progress')->comment('0 to 100, as at this date');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['milestone_id', 'reported_on']);
        });

        // A check on finished work.
        Schema::create('quality_inspections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('construction_milestones')->nullOnDelete();
            $table->string('title', 160);
            $table->date('inspected_on');
            $table->string('result', 16)->default('pending')->comment('passed, rework or failed');
            $table->string('inspector', 120)->nullable();
            $table->text('findings')->nullable();
            $table->date('recheck_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'project_id', 'inspected_on']);
            $table->index(['company_id', 'result']);
        });

        // A day's labour on site, by contractor.
        Schema::create('labour_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contractor_id')->nullable()->constrained('construction_parties')->nullOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('construction_milestones')->nullOnDelete();
            $table->date('worked_on');
            $table->unsignedSmallInteger('skilled')->default(0);
            $table->unsignedSmallInteger('unskilled')->default(0);
            $table->unsignedBigInteger('skilled_rate')->default(0)->comment('paise a head a day');
            $table->unsignedBigInteger('unskilled_rate')->default(0)->comment('paise a head a day');
            $table->unsignedBigInteger('amount')->default(0)->comment('paise, what the day cost');
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'project_id', 'worked_on']);
            $table->index('contractor_id');
        });

        // Money spent on site that is not labour or material purchases.
        Schema::create('site_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('construction_milestones')->nullOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('construction_parties')->nullOnDelete();
            $table->string('reference', 20);
            $table->string('category', 32);
            $table->string('title', 160);
            $table->unsignedBigInteger('amount')->comment('paise');
            $table->date('spent_on');
            $table->string('paid_mode', 24)->nullable();
            $table->string('bill_number', 80)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'project_id', 'spent_on']);
            $table->index(['company_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_expenses');
        Schema::dropIfExists('labour_entries');
        Schema::dropIfExists('quality_inspections');
        Schema::dropIfExists('milestone_updates');
        Schema::dropIfExists('construction_milestones');
        Schema::dropIfExists('construction_parties');
    }
};
