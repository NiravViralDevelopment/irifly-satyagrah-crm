<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing campaigns (a Facebook ad set, a hoarding, a portal listing) with
 * what was spent on them, so leads, visits and bookings can be traced back to
 * the money. Leads remember their campaign and the UTM tags of the link they
 * came from. New table and two nullable lead columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('code', 40)->comment('Used in enquiry links and utm_campaign');
            $table->string('source', 30);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedBigInteger('spend')->default(0)->comment('Paise');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->foreignId('campaign_id')->nullable()->after('source')->constrained()->nullOnDelete();
            $table->json('utm')->nullable()->after('campaign_id');
            $table->index(['company_id', 'campaign_id']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'campaign_id']);
            $table->dropConstrainedForeignId('campaign_id');
            $table->dropColumn('utm');
        });

        Schema::dropIfExists('campaigns');
    }
};
