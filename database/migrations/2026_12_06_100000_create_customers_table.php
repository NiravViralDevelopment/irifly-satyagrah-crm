<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer management (module 3): buyer, seller, investor, tenant and landlord
 * profiles, their requirements, a timeline, and the link from converted leads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('buyer');
            $table->string('name', 150);
            $table->string('mobile', 16)->comment('E.164, e.g. +919820041123');
            $table->string('alternate_mobile', 16)->nullable();
            $table->string('email')->nullable();
            $table->string('preferred_contact', 20)->default('call');
            $table->string('address', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('pincode', 6)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('organisation', 150)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('source', 30)->default('other');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'type']);
            $table->index(['company_id', 'assigned_to']);
            $table->index(['company_id', 'mobile']);
            $table->index(['company_id', 'city']);
            $table->index(['company_id', 'created_at']);
        });

        Schema::create('customer_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('intent', 20);
            $table->string('property_category', 30)->nullable();
            $table->string('property_type', 30)->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedBigInteger('budget_from')->nullable()->comment('paise');
            $table->unsignedBigInteger('budget_to')->nullable()->comment('paise');
            $table->unsignedInteger('area_from')->nullable()->comment('sq ft');
            $table->unsignedInteger('area_to')->nullable()->comment('sq ft');
            $table->string('locations', 255)->nullable();
            $table->string('timeline', 30)->nullable();
            $table->boolean('loan_required')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'status', 'intent']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('customer_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['customer_id', 'created_at']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });

        Schema::dropIfExists('customer_activities');
        Schema::dropIfExists('customer_requirements');
        Schema::dropIfExists('customers');
    }
};
