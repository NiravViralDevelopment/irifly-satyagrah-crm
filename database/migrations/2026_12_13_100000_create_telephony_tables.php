<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cloud telephony: each group's provider account (Exotel), and every call made
 * or received through it, with its recording, transcript and AI summary.
 * New tables only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telephony_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 20)->default('exotel');
            $table->boolean('enabled')->default(false);
            $table->string('account_sid', 100)->nullable();
            $table->text('api_key')->nullable()->comment('Encrypted');
            $table->text('api_token')->nullable()->comment('Encrypted');
            $table->string('subdomain', 100)->default('api.exotel.com')->comment('api.exotel.com (Singapore) or api.in.exotel.com (Mumbai)');
            $table->string('caller_id', 20)->nullable()->comment('The ExoPhone customers see');
            $table->string('webhook_token', 64)->unique()->comment('Identifies the group in webhook URLs');
            $table->boolean('record_calls')->default(true);
            $table->boolean('transcribe_calls')->default(true);
            $table->boolean('missed_call_follow_ups')->default(true);
            $table->boolean('leads_from_unknown_callers')->default(true);
            $table->timestamps();
        });

        Schema::create('calls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->comment('The salesperson on the call')->constrained()->nullOnDelete();
            $table->string('direction', 10);
            $table->string('status', 20);
            $table->string('provider', 20);
            $table->string('provider_call_id', 100)->nullable();
            $table->string('customer_number', 20)->comment('E.164');
            $table->string('agent_number', 20)->nullable()->comment('E.164');
            $table->timestamp('started_at');
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable()->comment('Ringing and talking');
            $table->unsignedInteger('talk_seconds')->nullable();
            $table->text('recording_url')->nullable()->comment("The provider's copy");
            $table->string('recording_path')->nullable()->comment('Our copy, on the private disk');
            $table->string('recording_status', 20)->nullable();
            $table->string('transcript_status', 20)->nullable();
            $table->string('transcript_job_id', 100)->nullable();
            $table->longText('transcript')->nullable();
            $table->string('transcript_language', 10)->nullable();
            $table->text('summary')->nullable();
            $table->text('key_points')->nullable()->comment('One point per line');
            $table->string('interest', 20)->nullable()->comment('From the summary: hot, warm, cold, not_interested');
            $table->string('next_step', 300)->nullable();
            $table->string('processing_error', 500)->nullable();
            $table->text('notes')->nullable()->comment("The salesperson's own remarks");
            $table->foreignId('follow_up_id')->nullable()->comment('Call-back planned for a missed call')->constrained()->nullOnDelete();
            $table->timestamp('logged_at')->nullable()->comment('When the finished call was written to the timeline');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'provider_call_id']);
            $table->index(['company_id', 'started_at']);
            $table->index(['user_id', 'started_at']);
            $table->index(['company_id', 'customer_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calls');
        Schema::dropIfExists('telephony_settings');
    }
};
