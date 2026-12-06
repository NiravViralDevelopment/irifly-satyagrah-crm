<?php

namespace App\Actions\Platform;

use App\Enums\BillingCycle;
use App\Enums\GroupStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The super admin opens an account for a new client: the group, its plan and
 * first paid period (or a free trial), its owner (the group admin) and,
 * when the first payment was taken directly, that payment.
 */
final class CreateGroup
{
    /**
     * @param  array<string, mixed>  $data  validated (money in paise)
     * @return array{company: Company, owner: User}
     */
    public function handle(array $data, User $by): array
    {
        return DB::transaction(function () use ($data, $by): array {
            $plan = Plan::query()->findOrFail($data['plan_id']);
            $cycle = BillingCycle::from($data['billing_cycle']);
            $trial = ($data['start_as'] ?? 'paid') === 'trial';
            $start = CarbonImmutable::parse($data['starts_on'] ?? now())->startOfDay();
            $periodEnd = $trial
                ? $start->addDays((int) $data['trial_days'])->endOfDay()
                : $start->addMonthsNoOverflow($cycle->months() * (int) ($data['periods'] ?? 1))->endOfDay();

            $company = new Company([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)),
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'city' => $data['city'] ?? null,
                'contact_name' => $data['contact_name'] ?? null,
                'gstin' => $data['gstin'] ?? null,
                'address' => $data['address'] ?? null,
            ]);
            $company->forceFill([
                'plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'status' => $trial ? GroupStatus::Trial : GroupStatus::Active,
                'trial_ends_at' => $trial ? $periodEnd : null,
                'current_period_ends_at' => $trial ? null : $periodEnd,
                'extra_users' => (int) ($data['extra_users'] ?? 0),
                'admin_notes' => $data['admin_notes'] ?? null,
            ])->save();

            $owner = new User;
            $owner->forceFill([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'phone' => $data['owner_phone'] ?? null,
                'password' => $data['owner_password'],
                'company_id' => $company->id,
                'role' => UserRole::Owner,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();

            if (! $trial && ! empty($data['record_payment'])) {
                $amounts = PaymentQuote::fromAmount((int) $data['payment_amount']);

                Payment::query()->create([
                    'company_id' => $company->id,
                    'reference' => PaymentQuote::nextReference(),
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                    'billing_cycle' => $cycle,
                    'months' => $cycle->months() * (int) ($data['periods'] ?? 1),
                    ...$amounts,
                    'method' => PaymentMethod::from($data['payment_method']),
                    'status' => PaymentStatus::Verified,
                    'transaction_reference' => $data['payment_reference'] ?? null,
                    'period_start' => $start->toDateString(),
                    'period_end' => $periodEnd->toDateString(),
                    'paid_at' => CarbonImmutable::parse($data['paid_on'] ?? now()),
                    'requested_by' => $by->id,
                    'verified_by' => $by->id,
                    'verified_at' => now(),
                    'notes' => 'First payment, taken directly when the account was opened.',
                ]);
            }

            Audit::log('group.created', "Group {$company->name} created on {$plan->name}".($trial ? ' (free trial)' : '')." with owner {$owner->email}", $company, [
                'plan' => $plan->code,
                'period_end' => $periodEnd->toDateString(),
            ]);

            return ['company' => $company, 'owner' => $owner];
        });
    }
}
