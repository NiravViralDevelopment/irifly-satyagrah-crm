<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inquiry management (module 5): each request someone makes, about a listing or
 * a requirement, with how fast it was answered. Every inquiry is linked to the
 * customer or lead with that mobile number, or creates a new lead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20)->comment('INQ-0001, numbered per company');
            $table->string('name', 150);
            $table->string('mobile', 16)->comment('E.164');
            $table->string('email')->nullable();
            $table->string('channel', 30);
            $table->timestamp('received_at');
            $table->text('message')->nullable();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('intent', 20)->nullable();
            $table->string('property_category', 30)->nullable();
            $table->string('property_type', 30)->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedBigInteger('budget_from')->nullable()->comment('paise');
            $table->unsignedBigInteger('budget_to')->nullable()->comment('paise');
            $table->string('locations', 255)->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamp('responded_at')->nullable()->comment('first reply');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'received_at']);
            $table->index(['company_id', 'assigned_to']);
            $table->index(['company_id', 'mobile']);
        });

        Schema::create('inquiry_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['inquiry_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_activities');
        Schema::dropIfExists('inquiries');
    }
};
