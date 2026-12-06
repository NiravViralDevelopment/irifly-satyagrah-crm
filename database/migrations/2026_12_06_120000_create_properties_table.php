<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Property management (module 4): listings, their photos and timeline, and the
 * link from leads to the listing they asked about.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20)->comment('P-0001, numbered per company');
            $table->string('name', 150);
            $table->string('listing_type', 10);
            $table->string('property_category', 30);
            $table->string('property_type', 30);
            $table->string('status', 20)->default('available');
            $table->unsignedBigInteger('price')->comment('paise; per month for rent and lease');
            $table->boolean('price_negotiable')->default(false);
            $table->unsignedBigInteger('deposit')->nullable()->comment('paise');
            $table->decimal('area', 12, 2)->nullable();
            $table->string('area_unit', 10)->default('sq_ft');
            $table->unsignedInteger('area_sq_ft')->nullable()->comment('area converted, for sorting and matching');
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->string('furnishing', 20)->nullable();
            $table->unsignedTinyInteger('parking')->nullable()->comment('spaces');
            $table->smallInteger('floor')->nullable();
            $table->unsignedSmallInteger('total_floors')->nullable();
            $table->string('facing', 20)->nullable();
            $table->string('possession', 30)->nullable();
            $table->date('available_from')->nullable();
            $table->string('rera_number', 60)->nullable();
            $table->string('project_name', 150)->nullable();
            $table->string('locality', 150);
            $table->string('city', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('pincode', 6)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('owner_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'listing_type', 'property_type']);
            $table->index(['company_id', 'city']);
            $table->index(['company_id', 'price']);
            $table->index(['company_id', 'created_at']);
        });

        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 20);
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedInteger('size')->comment('bytes');
            $table->unsignedSmallInteger('position')->default(0)->comment('0 is the cover photo');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['property_id', 'position']);
        });

        Schema::create('property_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['property_id', 'created_at']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('property_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('property_id');
        });

        Schema::dropIfExists('property_activities');
        Schema::dropIfExists('property_images');
        Schema::dropIfExists('properties');
    }
};
