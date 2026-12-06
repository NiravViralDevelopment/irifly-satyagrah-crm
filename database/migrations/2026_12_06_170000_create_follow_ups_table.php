<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 6, Follow-up management. Each follow-up belongs to one lead, customer
 * or inquiry. A lead's "next follow-up" is its earliest pending follow-up, kept
 * on the lead for the lists, board and dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('call');
            $table->dateTime('due_at');
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable()->comment('What to talk about');
            $table->string('outcome', 30)->nullable();
            $table->text('result')->nullable()->comment('What happened');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status', 'due_at']);
            $table->index(['assigned_to', 'status', 'due_at']);
        });

        // Bring over the next follow-up already set on open leads.
        $now = now();
        DB::table('leads')
            ->whereNotNull('next_follow_up_at')
            ->whereNull('deleted_at')
            ->whereNotIn('status', ['converted', 'lost'])
            ->chunkById(500, function ($leads) use ($now): void {
                DB::table('follow_ups')->insert($leads->map(fn ($lead): array => [
                    'company_id' => $lead->company_id,
                    'project_id' => $lead->project_id,
                    'lead_id' => $lead->id,
                    'type' => 'call',
                    'due_at' => $lead->next_follow_up_at,
                    'status' => 'pending',
                    'assigned_to' => $lead->assigned_to,
                    'created_by' => $lead->created_by,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
