<?php

namespace Tests\Feature\Platform;

use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\SubscriptionNotice;
use App\Support\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private Company $group;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->group = Company::factory()->onPlan('starter')->create(['current_period_ends_at' => now()->addDays(3)]);
        $this->owner = User::factory()->inCompany($this->group, UserRole::Owner)->create();
    }

    private function planId(string $code): int
    {
        return (int) Plan::query()->where('code', $code)->value('id');
    }

    private function requestRenewal(string $plan = 'business', string $cycle = 'monthly'): Payment
    {
        $this->actingAs($this->owner)
            ->post(route('subscription.store'), ['plan_id' => $this->planId($plan), 'billing_cycle' => $cycle])
            ->assertSessionHasNoErrors();

        return Payment::query()->where('company_id', $this->group->id)->latest('id')->firstOrFail();
    }

    public function test_the_owner_sees_the_plan_and_the_plans_to_choose_from(): void
    {
        $this->actingAs($this->owner)->get(route('subscription.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('subscription/index')
                ->where('group.plan.code', 'starter')
                ->where('group.subscription.phase', 'active')
                ->where('group.subscription.daysLeft', 3)
                ->has('plans', 3));
    }

    public function test_only_owners_and_admins_manage_the_subscription(): void
    {
        $agent = User::factory()->inCompany($this->group)->create();

        $this->actingAs($agent)->get(route('subscription.index'))->assertForbidden();
        $this->actingAs($agent)->post(route('subscription.store'), ['plan_id' => $this->planId('business'), 'billing_cycle' => 'monthly'])
            ->assertForbidden();
    }

    public function test_choosing_a_plan_opens_a_upi_payment_with_gst(): void
    {
        Platform::set(['upi_vpa' => 'irifly@okaxis', 'upi_payee_name' => 'Irifly Technologies']);

        $payment = $this->requestRenewal('business', 'monthly');

        $this->assertSame(PaymentStatus::Awaiting, $payment->status);
        $this->assertSame(399900, $payment->amount);
        $this->assertSame(71982, $payment->gst_amount);
        $this->assertSame(471882, $payment->total);
        $this->assertSame(1, $payment->months);

        $this->actingAs($this->owner)->get(route('subscription.pay', $payment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('subscription/pay')
                ->where('payment.reference', $payment->reference)
                ->where('upi.link', fn (string $link) => str_starts_with($link, 'upi://pay?')
                    && str_contains($link, 'pa=irifly%40okaxis')
                    && str_contains($link, 'am=4718.82')
                    && str_contains($link, 'cu=INR')));

        // Asking again replaces the unpaid request instead of piling them up.
        $second = $this->requestRenewal('enterprise', 'yearly');
        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);
        $this->assertSame(12, $second->months);
        $this->assertSame(5999000, $second->amount);
    }

    public function test_a_plan_too_small_for_the_team_cannot_be_chosen(): void
    {
        $this->group->forceFill(['plan_id' => $this->planId('business')])->save();
        User::factory()->count(6)->inCompany($this->group)->create(); // 7 active users

        $this->actingAs($this->owner)
            ->post(route('subscription.store'), ['plan_id' => $this->planId('starter'), 'billing_cycle' => 'monthly'])
            ->assertSessionHasErrors('plan_id');
    }

    public function test_the_group_submits_the_utr_and_the_super_admin_verifies_it(): void
    {
        Storage::fake('local');
        $payment = $this->requestRenewal('business');

        $this->actingAs($this->owner)->post(route('subscription.submit', $payment), ['transaction_reference' => 'bad ref'])
            ->assertSessionHasErrors('transaction_reference');

        $this->actingAs($this->owner)->post(route('subscription.submit', $payment), [
            'transaction_reference' => '412345678901',
            'proof' => UploadedFile::fake()->image('upi.png', 400, 800),
        ])->assertRedirect(route('subscription.index'));

        $payment->refresh();
        $this->assertSame(PaymentStatus::Submitted, $payment->status);
        $this->assertSame('412345678901', $payment->transaction_reference);
        Storage::disk('local')->assertExists($payment->proof_path);

        $admin = User::factory()->create(['is_super_admin' => true, 'company_id' => null]);
        $this->actingAs($admin)->get(route('admin.payments.index'))
            ->assertInertia(fn (Assert $page) => $page->component('admin/payments/index')->has('payments.data', 1));
        $this->actingAs($admin)->get(route('admin.payments.proof', $payment))->assertOk();

        $this->actingAs($admin)->post(route('admin.payments.verify', $payment))->assertSessionHasNoErrors();

        $this->group->refresh();
        $this->assertSame('business', $this->group->plan->code);
        $this->assertSame(GroupStatus::Active, $this->group->status);
        // Paid early: the new month starts when the current one ends.
        $this->assertSame(now()->addDays(3)->addMonthNoOverflow()->toDateString(), $this->group->current_period_ends_at->toDateString());
        $this->assertSame(PaymentStatus::Verified, $payment->fresh()->status);

        Notification::assertSentTo($this->owner, SubscriptionNotice::class, fn (SubscriptionNotice $n) => $n->kind === SubscriptionNotice::PAYMENT_VERIFIED);

        $this->actingAs($this->owner)->get(route('subscription.receipt', $payment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('subscription/receipt'));
    }

    public function test_a_rejected_payment_tells_the_group_why(): void
    {
        $payment = $this->requestRenewal();
        $this->actingAs($this->owner)->post(route('subscription.submit', $payment), ['transaction_reference' => '412345678901']);

        $admin = User::factory()->create(['is_super_admin' => true, 'company_id' => null]);
        $this->actingAs($admin)->post(route('admin.payments.reject', $payment), [])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('admin.payments.reject', $payment), ['reason' => 'No payment with this UTR reached our account'])
            ->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::Rejected, $payment->fresh()->status);
        $this->assertSame('starter', $this->group->fresh()->plan->code);
        Notification::assertSentTo($this->owner, SubscriptionNotice::class, fn (SubscriptionNotice $n) => $n->kind === SubscriptionNotice::PAYMENT_REJECTED);
    }

    public function test_a_upi_reference_cannot_claim_two_payments(): void
    {
        $other = Company::factory()->create();
        Payment::query()->create([
            'company_id' => $other->id,
            'reference' => 'IRF-2026-9999',
            'plan_name' => 'Starter',
            'billing_cycle' => 'monthly',
            'months' => 1,
            'amount' => 199900,
            'gst_percent' => 18,
            'gst_amount' => 35982,
            'total' => 235882,
            'method' => 'upi_qr',
            'status' => PaymentStatus::Verified,
            'transaction_reference' => '412345678901',
        ]);

        $payment = $this->requestRenewal();
        $this->actingAs($this->owner)->post(route('subscription.submit', $payment), ['transaction_reference' => '412345678901'])
            ->assertSessionHasErrors('transaction_reference');
        $this->assertSame(PaymentStatus::Awaiting, $payment->fresh()->status);
    }

    public function test_another_groups_payment_cannot_be_opened(): void
    {
        $other = Company::factory()->create();
        $otherOwner = User::factory()->inCompany($other, UserRole::Owner)->create();
        $payment = $this->requestRenewal();

        $this->actingAs($otherOwner)->get(route('subscription.pay', $payment))->assertNotFound();
        $this->actingAs($otherOwner)->post(route('subscription.submit', $payment), ['transaction_reference' => '412345678901'])->assertNotFound();
    }

    public function test_the_grace_period_keeps_the_crm_open(): void
    {
        $this->group->forceFill(['current_period_ends_at' => now()->subDays(2)])->save();

        $this->actingAs($this->owner)->get(route('leads.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('leads/index'));
        $this->actingAs($this->owner)->get(route('subscription.index'))
            ->assertInertia(fn (Assert $page) => $page->where('group.subscription.phase', 'grace'));
    }

    public function test_an_expired_group_can_only_renew(): void
    {
        $this->group->forceFill(['current_period_ends_at' => now()->subDays(Platform::graceDays() + 1)])->save();
        $agent = User::factory()->inCompany($this->group)->create();

        $this->actingAs($this->owner)->get(route('leads.index'))->assertRedirect(route('subscription.index'));
        $this->actingAs($this->owner)->get(route('subscription.index'))->assertOk();

        $this->actingAs($agent)->get(route('leads.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('account-paused')->where('canRenew', false));

        // Paying after expiry starts a fresh month from today.
        $payment = $this->requestRenewal('starter');
        $admin = User::factory()->create(['is_super_admin' => true, 'company_id' => null]);
        $this->actingAs($admin)->post(route('admin.payments.verify', $payment))->assertSessionHasNoErrors();

        $this->assertSame(now()->addMonthNoOverflow()->toDateString(), $this->group->fresh()->current_period_ends_at->toDateString());
        $agent->refresh();
        $this->actingAs($agent)->get(route('leads.index'))->assertInertia(fn (Assert $page) => $page->component('leads/index'));
    }

    public function test_renewal_reminders_go_out_before_the_end_date(): void
    {
        Platform::set(['reminder_days' => 3]);
        $quiet = Company::factory()->create(['current_period_ends_at' => now()->addDays(20)]);
        $quietOwner = User::factory()->inCompany($quiet, UserRole::Owner)->create();

        $this->artisan('irifly:subscription-reminders')->assertSuccessful();

        Notification::assertSentTo($this->owner, SubscriptionNotice::class, fn (SubscriptionNotice $n) => $n->kind === SubscriptionNotice::RENEWAL_DUE);
        Notification::assertNotSentTo($quietOwner, SubscriptionNotice::class);
    }

    public function test_self_sign_up_can_be_closed(): void
    {
        Platform::set(['allow_signups' => 0]);
        auth()->logout();

        $this->post(route('register.store'), [
            'name' => 'New Person',
            'email' => 'new@example.test',
            'password' => 'Str0ng-pass-2026',
            'password_confirmation' => 'Str0ng-pass-2026',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }
}
