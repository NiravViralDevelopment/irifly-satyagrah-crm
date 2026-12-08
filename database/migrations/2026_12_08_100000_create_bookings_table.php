<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A sale: one unit, one customer, the money agreed and what has happened since.
 * Purely additive, so nothing already in the database changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 20);
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 24)->default('booked');

            $table->date('booked_on');
            $table->unsignedBigInteger('agreement_value')->comment('paise, before discount');
            $table->unsignedBigInteger('discount')->default(0)->comment('paise');
            $table->string('discount_reason', 160)->nullable();
            $table->unsignedBigInteger('other_charges')->default(0)->comment('paise: parking, maintenance, and so on');
            $table->unsignedBigInteger('net_value')->comment('paise: agreement value less discount, plus other charges');

            $table->unsignedBigInteger('token_amount')->nullable()->comment('paise');
            $table->date('token_paid_on')->nullable();
            $table->string('token_mode', 24)->nullable();
            $table->string('token_reference', 80)->nullable();

            $table->date('agreement_on')->nullable();
            $table->string('agreement_number', 80)->nullable();
            $table->date('registered_on')->nullable();

            $table->date('cancelled_on')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->unsignedBigInteger('refund_amount')->nullable()->comment('paise');
            $table->date('refunded_on')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'project_id', 'status']);
            $table->index(['company_id', 'booked_on']);
            $table->index('property_id');
            $table->index('customer_id');
        });

        Schema::create('booking_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 32);
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_activities');
        Schema::dropIfExists('bookings');
    }
};
