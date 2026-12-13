<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp Business messaging: each group's account, its message templates and
 * every message sent. Demo groups can use a demo account that records messages
 * without sending them. Also adds the WhatsApp module to the Business and
 * Enterprise plans, and a flag marking a group as a demo.
 */
return new class extends Migration
{
    private const MODULE = 'whatsapp';

    private const PLANS = ['business', 'enterprise'];

    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false)->after('daily_sales_report')
                ->comment('Sample data group: demo integrations are allowed');
        });

        Schema::create('whatsapp_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 20)->default('demo');
            $table->boolean('enabled')->default(false);
            $table->string('sender_number', 20)->nullable()->comment('The WhatsApp Business number customers see, E.164');
            $table->text('api_key')->nullable()->comment('Encrypted');
            $table->string('account_id', 100)->nullable();
            $table->boolean('visit_confirmation')->default(true);
            $table->boolean('visit_reminder')->default(true);
            $table->boolean('booking_confirmation')->default(true);
            $table->boolean('payment_receipt')->default(true);
            $table->boolean('daily_report')->default(true);
            $table->timestamps();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40)->comment('visit_confirmation, follow_up, or custom_* for ones the group added');
            $table->string('name', 80);
            $table->text('body');
            $table->string('category', 20)->default('utility')->comment('utility or marketing, as WhatsApp classes templates');
            $table->timestamps();

            $table->unique(['company_id', 'key']);
        });

        Schema::create('whatsapp_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->comment('A team member, for the evening report')->constrained('users')->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->comment('Null when sent automatically')->constrained('users')->nullOnDelete();
            $table->string('trigger', 30)->comment('manual, visit_confirmation, visit_reminder, booking_confirmation, payment_receipt, daily_report');
            $table->string('template_key', 40)->nullable();
            $table->nullableMorphs('related');
            $table->string('recipient_name', 150)->nullable();
            $table->string('to_number', 20)->comment('E.164');
            $table->text('body');
            $table->string('status', 20);
            $table->string('provider', 20);
            $table->boolean('is_demo')->default(false)->comment('Recorded only, never sent');
            $table->string('provider_message_id', 100)->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'created_at']);
            $table->index(['company_id', 'trigger']);
        });

        foreach (DB::table('plans')->whereIn('code', self::PLANS)->get(['id', 'modules']) as $plan) {
            $modules = json_decode((string) $plan->modules, true) ?: [];

            if (! in_array(self::MODULE, $modules, true)) {
                $modules[] = self::MODULE;
                DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode(array_values($modules))]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('plans')->whereIn('code', self::PLANS)->get(['id', 'modules']) as $plan) {
            $modules = array_values(array_diff(json_decode((string) $plan->modules, true) ?: [], [self::MODULE]));
            DB::table('plans')->where('id', $plan->id)->update(['modules' => json_encode($modules)]);
        }

        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_templates');
        Schema::dropIfExists('whatsapp_settings');

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn('is_demo');
        });
    }
};
