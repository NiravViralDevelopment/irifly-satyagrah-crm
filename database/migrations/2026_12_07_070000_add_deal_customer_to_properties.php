<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The customer who booked, bought or rented a listing, and when.
 * Separate from the owner (the seller or landlord).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->foreignId('deal_customer_id')->nullable()->after('owner_customer_id')->constrained('customers')->nullOnDelete();
            $table->timestamp('deal_at')->nullable()->after('deal_customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('deal_customer_id');
            $table->dropColumn('deal_at');
        });
    }
};
