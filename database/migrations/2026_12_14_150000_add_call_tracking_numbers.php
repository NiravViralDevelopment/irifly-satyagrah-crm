<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Call tracking: a campaign can have its own phone number (an extra ExoPhone),
 * so a call to that number is known to come from that campaign. A call keeps the
 * company number that was dialled and the campaign it belongs to.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('phone_number', 20)->nullable()->after('source');
            $table->unique(['company_id', 'phone_number']);
        });

        Schema::table('calls', function (Blueprint $table) {
            $table->string('line_number', 20)->nullable()->after('agent_number');
            $table->foreignId('campaign_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
            $table->index(['company_id', 'campaign_id']);
        });
    }

    public function down(): void
    {
        Schema::table('calls', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'campaign_id']);
            $table->dropConstrainedForeignId('campaign_id');
            $table->dropColumn('line_number');
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'phone_number']);
            $table->dropColumn('phone_number');
        });
    }
};
