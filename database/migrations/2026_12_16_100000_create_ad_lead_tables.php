<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Leads from ad lead forms (Google Ads, Facebook and Instagram) and the
 * daily spend each ad platform reports for a campaign.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table): void {
            // Which ad platform runs the campaign, and its campaign ID there, to match incoming leads and spend.
            $table->string('ad_platform', 20)->nullable()->after('source');
            $table->string('ad_campaign_id', 64)->nullable()->after('ad_platform');
            // Set once spend comes in day by day; the spend is then the sum of those days.
            $table->timestamp('spend_synced_at')->nullable()->after('spend');
            $table->index(['company_id', 'ad_platform', 'ad_campaign_id']);
        });

        Schema::create('ad_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            $table->boolean('enabled')->default(false);
            // Demo groups only: sample leads and spend arrive on their own.
            $table->boolean('demo')->default(false);
            // The key Google Ads sends with each lead; identifies the group.
            $table->string('webhook_key', 64)->nullable()->unique();
            $table->timestamp('last_lead_at')->nullable();
            $table->timestamp('last_test_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'platform']);
        });

        Schema::create('ad_leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            // The platform's own lead ID, so a lead sent twice is recorded once.
            $table->string('external_id', 191);
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150)->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('form_name', 150)->nullable();
            $table->string('ad_campaign_id', 64)->nullable();
            // created a lead, repeat of an existing lead, or skipped (no usable mobile number)
            $table->string('outcome', 20);
            $table->json('answers')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamp('received_at');
            $table->timestamps();
            $table->unique(['company_id', 'platform', 'external_id']);
            $table->index(['company_id', 'received_at']);
        });

        Schema::create('campaign_spends', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->date('spent_on');
            $table->unsignedBigInteger('amount'); // paise
            // google_ads or meta as the platform reported it; manual for spend typed in before syncing began
            $table->string('source', 20);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->unique(['campaign_id', 'spent_on', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_spends');
        Schema::dropIfExists('ad_leads');
        Schema::dropIfExists('ad_connections');

        Schema::table('campaigns', function (Blueprint $table): void {
            $table->dropIndex(['company_id', 'ad_platform', 'ad_campaign_id']);
            $table->dropColumn(['ad_platform', 'ad_campaign_id', 'spend_synced_at']);
        });
    }
};
