<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The SaaS platform: plans with their modules, each group's subscription,
 * payments, platform settings, the super admin's audit log, and super admins.
 * In code a group (tenant) is a Company.
 */
return new class extends Migration
{
    /** The plans from the Irifly product plan. Prices in paise. */
    private const PLANS = [
        ['starter', 'Starter', 'For small brokerages getting organised.', 1999, 19990, 5, 1,
            ['dashboard', 'leads', 'customers', 'properties', 'inquiries', 'follow_ups', 'tasks']],
        ['business', 'Business', 'For growing teams with site visits and deals.', 3999, 39990, 15, 5,
            ['dashboard', 'leads', 'customers', 'properties', 'inquiries', 'follow_ups', 'tasks',
                'site_visits', 'agents', 'deals', 'documents', 'reports']],
        ['enterprise', 'Enterprise', 'For builders and agencies with several projects and offices.', 5999, 59990, 30, null,
            ['dashboard', 'leads', 'customers', 'properties', 'inquiries', 'follow_ups', 'tasks',
                'site_visits', 'agents', 'deals', 'documents', 'reports', 'expenses', 'users_roles', 'branches']],
    ];

    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('monthly_price')->comment('paise, before GST');
            $table->unsignedBigInteger('yearly_price')->nullable()->comment('paise, before GST; null = no yearly billing');
            $table->unsignedSmallInteger('user_limit');
            $table->unsignedSmallInteger('project_limit')->nullable()->comment('null = unlimited');
            $table->json('modules');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true)->comment('shown to groups on their subscription page');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        foreach (self::PLANS as $i => [$code, $name, $description, $monthly, $yearly, $users, $projects, $modules]) {
            DB::table('plans')->insert([
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'monthly_price' => $monthly * 100,
                'yearly_price' => $yearly * 100,
                'user_limit' => $users,
                'project_limit' => $projects,
                'modules' => json_encode($modules),
                'is_active' => true,
                'is_public' => true,
                'sort_order' => $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('city')->constrained()->nullOnDelete();
            $table->string('billing_cycle', 10)->default('monthly')->after('plan_id');
            $table->timestamp('current_period_ends_at')->nullable()->after('trial_ends_at');
            $table->unsignedSmallInteger('extra_users')->default(0);
            $table->json('module_overrides')->nullable()->comment('{"deals": true, "expenses": false} on top of the plan');
            $table->string('contact_name', 120)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('status_reason', 255)->nullable();
            $table->text('admin_notes')->nullable();
        });

        // Existing groups keep their plan and get a month to settle onto the new billing.
        $plans = DB::table('plans')->pluck('id', 'code');

        foreach (DB::table('companies')->get(['id', 'plan', 'status']) as $company) {
            DB::table('companies')->where('id', $company->id)->update([
                'plan_id' => $plans[$company->plan] ?? $plans['starter'],
                'current_period_ends_at' => $company->status === 'active' ? now()->addDays(30) : null,
            ]);
        }

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('plan');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('role');
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 30)->unique()->comment('IRF-2026-0001');
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name', 80);
            $table->string('billing_cycle', 10);
            $table->unsignedSmallInteger('months');
            $table->unsignedBigInteger('amount')->comment('paise, before GST');
            $table->decimal('gst_percent', 5, 2)->default(0);
            $table->unsignedBigInteger('gst_amount')->default(0);
            $table->unsignedBigInteger('total')->comment('paise, GST included');
            $table->string('method', 20);
            $table->string('status', 20);
            $table->string('transaction_reference', 60)->nullable()->comment('UTR or cheque number');
            $table->string('proof_path')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['status', 'submitted_at']);
            $table->index('paid_at');
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('summary', 255);
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['company_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('payments');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_super_admin', 'last_login_at']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->string('plan')->default('starter');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn([
                'billing_cycle', 'current_period_ends_at', 'extra_users', 'module_overrides',
                'contact_name', 'gstin', 'address', 'status_reason', 'admin_notes',
            ]);
        });

        Schema::dropIfExists('plans');
    }
};
