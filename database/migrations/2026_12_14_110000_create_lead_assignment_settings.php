<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who new leads go to when nobody picks someone: round-robin across the
 * chosen people, with an optional cap on how many open leads each can hold.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_assignment_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->json('user_ids')->nullable();
            $table->unsignedSmallInteger('max_open_leads')->nullable();
            // The last person given a lead, so the next one goes to whoever follows them.
            $table->foreignId('last_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_assignment_settings');
    }
};
