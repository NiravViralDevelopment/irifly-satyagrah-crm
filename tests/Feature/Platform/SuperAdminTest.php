<?php

namespace Tests\Feature\Platform;

use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Support\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_super_admin' => true, 'company_id' => null]);
    }

    private function planId(string $code): int
    {
        return (int) Plan::query()->where('code', $code)->value('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function newGroup(array $overrides = []): array
    {
        return [
            'name' => 'Bhavya Group',
            'contact_name' => 'Bhavya Shah',
            'email' => 'accounts@bhavya.test',
            'city' => 'Ahmedabad',
            'gstin' => '24abcde1234f1z5',
            'plan_id' => $this->planId('business'),
            'billing_cycle' => 'monthly',
            'start_as' => 'paid',
            'starts_on' => now()->toDateString(),
            'periods' => 1,
            'owner_name' => 'Bhavya Shah',
            'owner_email' => 'Bhavya@Bhavya.test',
            'owner_phone' => '98250 12345',
            'owner_password' => 'Str0ng-pass-2026',
            'record_payment' => true,
            'payment_amount' => '3,999',
            'payment_method' => 'upi',
            'payment_reference' => '412345678901',
            'paid_on' => now()->toDateString(),
            ...$overrides,
        ];
    }

    public function test_only_super_admins_can_open_the_admin_area(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $owner = User::factory()->inCompany(Company::factory()->create(), UserRole::Owner)->create();
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertNotFound();
        $this->actingAs($owner)->get(route('admin.groups.index'))->assertNotFound();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/dashboard'));
    }

    public function test_super_admins_are_sent_from_the_crm_to_the_admin_area(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->assertSame(0, Company::query()->count(), 'A super admin should not get a trial group.');
    }

    public function test_a_super_admin_creates_a_group_with_its_owner_and_first_payment(): void
    {
        $this->actingAs($this->admin)->post(route('admin.groups.store'), $this->newGroup())->assertSessionHasNoErrors();

        $group = Company::query()->where('name', 'Bhavya Group')->firstOrFail();
        $this->assertSame('business', $group->plan->code);
        $this->assertSame(GroupStatus::Active, $group->status);
        $this->assertSame('24ABCDE1234F1Z5', $group->gstin);
        $this->assertSame(now()->addMonthNoOverflow()->toDateString(), $group->current_period_ends_at->toDateString());

        $owner = User::query()->where('email', 'bhavya@bhavya.test')->firstOrFail();
        $this->assertSame($group->id, $owner->company_id);
        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertSame('+919825012345', $owner->phone);
        $this->assertNotNull($owner->email_verified_at);

        $payment = Payment::query()->where('company_id', $group->id)->firstOrFail();
        $this->assertSame(PaymentStatus::Verified, $payment->status);
        $this->assertSame(399900, $payment->amount);
        $this->assertSame(471882, $payment->total); // 18% GST

        $this->assertTrue(AuditLog::query()->where('action', 'group.created')->where('company_id', $group->id)->exists());

        // The owner can sign straight in and use a Business module.
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($owner)->get('/deals')->assertInertia(fn (Assert $page) => $page->component('coming-soon'));
    }

    public function test_a_group_can_start_on_a_free_trial(): void
    {
        $this->actingAs($this->admin)->post(route('admin.groups.store'), $this->newGroup([
            'start_as' => 'trial',
            'trial_days' => 10,
            'record_payment' => false,
            'payment_amount' => null,
            'payment_method' => null,
        ]))->assertSessionHasNoErrors();

        $group = Company::query()->where('name', 'Bhavya Group')->firstOrFail();
        $this->assertSame(GroupStatus::Trial, $group->status);
        $this->assertSame(now()->addDays(10)->toDateString(), $group->trial_ends_at->toDateString());
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_group_creation_is_validated(): void
    {
        User::factory()->create(['email' => 'taken@bhavya.test']);

        $this->actingAs($this->admin)->post(route('admin.groups.store'), $this->newGroup([
            'name' => '',
            'gstin' => 'NOT-A-GSTIN',
            'owner_email' => 'taken@bhavya.test',
            'payment_amount' => '',
        ]))->assertSessionHasErrors(['name', 'gstin', 'owner_email', 'payment_amount']);

        $this->assertSame(0, Company::query()->count());
    }

    public function test_the_plan_decides_which_modules_a_group_can_open(): void
    {
        $group = Company::factory()->onPlan('starter')->create();
        $owner = User::factory()->inCompany($group, UserRole::Owner)->create();

        $this->actingAs($owner)->get('/deals')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('module-locked')
                ->where('module.value', 'deals')
                ->where('currentPlan', 'Starter')
                ->where('canUpgrade', true)
                ->has('plans', 2));

        $this->actingAs($this->admin)->put(route('admin.groups.subscription', $group), [
            'plan_id' => $this->planId('business'),
            'billing_cycle' => 'monthly',
            'phase' => 'active',
            'ends_on' => now()->addMonth()->toDateString(),
            'extra_users' => 5,
        ])->assertSessionHasNoErrors();

        $group->refresh();
        $this->assertSame('business', $group->plan->code);
        $this->assertSame(20, $group->userLimit());

        // The test reuses one User object across requests; a real request loads it fresh.
        $owner->refresh();
        $this->actingAs($owner)->get('/deals')->assertInertia(fn (Assert $page) => $page->component('coming-soon'));
    }

    public function test_module_switches_override_the_plan_for_one_group(): void
    {
        $group = Company::factory()->onPlan('starter')->create();
        $owner = User::factory()->inCompany($group, UserRole::Owner)->create();

        $this->actingAs($this->admin)->put(route('admin.groups.modules', $group), [
            'overrides' => ['deals' => 'on', 'inquiries' => 'off', 'leads' => 'plan'],
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->get('/deals')->assertInertia(fn (Assert $page) => $page->component('coming-soon'));
        $this->actingAs($owner)->get(route('inquiries.index'))->assertInertia(fn (Assert $page) => $page->component('module-locked'));
        $this->actingAs($owner)->get(route('leads.index'))->assertInertia(fn (Assert $page) => $page->component('leads/index'));
    }

    public function test_suspending_a_group_closes_its_crm_until_reactivated(): void
    {
        $group = Company::factory()->create();
        $owner = User::factory()->inCompany($group, UserRole::Owner)->create();

        $this->actingAs($this->admin)->patch(route('admin.groups.status', $group), ['action' => 'suspend'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->patch(route('admin.groups.status', $group), ['action' => 'suspend', 'reason' => 'Payment dispute'])
            ->assertSessionHasNoErrors();
        $this->assertSame(GroupStatus::Suspended, $group->fresh()->status);

        $this->actingAs($owner)->get(route('leads.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('account-paused')
                ->where('phase.phase', 'suspended')
                ->where('reason', 'Payment dispute')
                ->where('canRenew', false));

        $this->actingAs($this->admin)->patch(route('admin.groups.status', $group), ['action' => 'reactivate'])->assertSessionHasNoErrors();
        $owner->refresh();
        $this->actingAs($owner)->get(route('leads.index'))->assertInertia(fn (Assert $page) => $page->component('leads/index'));
    }

    public function test_a_super_admin_can_record_a_payment_by_hand(): void
    {
        $group = Company::factory()->create(['current_period_ends_at' => now()->addDays(5)]);

        $this->actingAs($this->admin)->post(route('admin.groups.payments.store', $group), [
            'plan_id' => $this->planId('enterprise'),
            'billing_cycle' => 'yearly',
            'periods' => 1,
            'amount' => '59,990',
            'method' => 'bank_transfer',
            'transaction_reference' => 'NEFT0001',
            'paid_on' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $group->refresh();
        $this->assertSame('enterprise', $group->plan->code);
        // A renewal before the end runs on from the current end date.
        $this->assertSame(now()->addDays(5)->addYearNoOverflow()->toDateString(), $group->current_period_ends_at->toDateString());
    }

    public function test_the_group_user_limit_applies_when_a_super_admin_adds_people(): void
    {
        $group = Company::factory()->onPlan('starter')->create();
        User::factory()->count(5)->inCompany($group)->create();

        $this->actingAs($this->admin)->post(route('admin.groups.users.store', $group), [
            'name' => 'One Too Many',
            'email' => 'extra@group.test',
            'role' => 'agent',
            'password' => 'Str0ng-pass-2026',
        ])->assertSessionHasErrors();

        $this->assertDatabaseMissing('users', ['email' => 'extra@group.test']);
    }

    public function test_plans_can_be_edited(): void
    {
        $starter = Plan::query()->where('code', 'starter')->firstOrFail();

        $this->actingAs($this->admin)->patch(route('admin.plans.update', $starter), [
            'code' => 'starter',
            'name' => 'Starter',
            'monthly_price' => '2,499',
            'yearly_price' => '24,990',
            'user_limit' => 6,
            'project_limit' => 2,
            'modules' => ['dashboard', 'leads', 'customers'],
            'is_active' => true,
            'is_public' => true,
        ])->assertSessionHasNoErrors();

        $starter->refresh();
        $this->assertSame(249900, $starter->monthly_price);
        $this->assertSame(['dashboard', 'leads', 'customers'], $starter->modules);

        $this->actingAs($this->admin)->patch(route('admin.plans.update', $starter), [
            'code' => 'starter',
            'name' => 'Starter',
            'monthly_price' => '2,499',
            'user_limit' => 6,
            'modules' => ['not_a_module'],
        ])->assertSessionHasErrors('modules.0');
    }

    public function test_platform_settings_are_saved(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'business_name' => 'Irifly Technologies',
            'upi_vpa' => 'irifly@okaxis',
            'upi_payee_name' => 'Irifly Technologies',
            'gst_percent' => 18,
            'grace_days' => 5,
            'trial_days' => 14,
            'trial_plan' => 'starter',
            'allow_signups' => false,
            'reminder_days' => 7,
            'invoice_prefix' => 'IRF',
        ])->assertSessionHasNoErrors();

        Platform::flush();
        $this->assertSame('irifly@okaxis', Platform::get('upi_vpa'));
        $this->assertSame(5, Platform::graceDays());
        $this->assertFalse(Platform::signupsOpen());

        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'business_name' => 'Irifly Technologies',
            'upi_vpa' => 'not a upi id',
            'gst_percent' => 18,
            'grace_days' => 5,
            'trial_days' => 14,
            'trial_plan' => 'starter',
            'reminder_days' => 7,
            'invoice_prefix' => 'IRF',
        ])->assertSessionHasErrors('upi_vpa');
    }

    public function test_super_admins_can_add_others_but_not_turn_themselves_off(): void
    {
        $this->actingAs($this->admin)->post(route('admin.admins.store'), [
            'name' => 'Second Admin',
            'email' => 'ops@irifly.test',
            'password' => 'Str0ng-pass-2026',
            'password_confirmation' => 'Str0ng-pass-2026',
        ])->assertSessionHasNoErrors();

        $second = User::query()->where('email', 'ops@irifly.test')->firstOrFail();
        $this->assertTrue($second->isSuperAdmin());
        $this->assertNull($second->company_id);

        $this->actingAs($this->admin)->patch(route('admin.admins.toggle', $this->admin))->assertSessionHasErrors();
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_the_first_platform_admin_is_created_from_the_command_line(): void
    {
        $this->artisan('irifly:super-admin', ['email' => 'Founder@Irifly.test', '--name' => 'Founder'])
            ->expectsQuestion('Password (at least 8 characters, letters and numbers)', 'Str0ng-pass-2026')
            ->expectsQuestion('Type the password again', 'Str0ng-pass-2026')
            ->assertSuccessful();

        $founder = User::query()->where('email', 'founder@irifly.test')->firstOrFail();
        $this->assertTrue($founder->isSuperAdmin());
        $this->assertTrue(password_verify('Str0ng-pass-2026', $founder->password));

        // A group member's email cannot be turned into a platform admin.
        $member = User::factory()->inCompany(Company::factory()->create())->create();
        $this->artisan('irifly:super-admin', ['email' => $member->email])->assertFailed();
        $this->assertFalse($member->fresh()->isSuperAdmin());
    }
}
