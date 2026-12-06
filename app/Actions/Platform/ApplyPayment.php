<?php

namespace App\Actions\Platform;

use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\SubscriptionNotice;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Marks a payment as paid and moves the group onto its plan. The paid months
 * are added after the current period, so renewing early never loses days; a
 * group that has not paid yet, or is past its end date, starts from today. A new plan applies at once.
 */
final class ApplyPayment
{
    public function handle(Payment $payment, User $by, bool $notify = true): Payment
    {
        DB::transaction(function () use ($payment, $by): void {
            /** @var Company $company */
            $company = Company::query()->lockForUpdate()->findOrFail($payment->company_id);

            $currentEnd = $company->status === GroupStatus::Active ? $company->current_period_ends_at : null;
            $start = $currentEnd !== null && $currentEnd->isFuture()
                ? CarbonImmutable::parse($currentEnd)
                : CarbonImmutable::now();
            $end = $start->addMonthsNoOverflow($payment->months)->endOfDay();

            $payment->forceFill([
                'status' => PaymentStatus::Verified,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'paid_at' => $payment->paid_at ?? now(),
                'verified_by' => $by->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ])->save();

            $company->forceFill([
                'plan_id' => $payment->plan_id ?? $company->plan_id,
                'billing_cycle' => $payment->billing_cycle,
                'status' => GroupStatus::Active,
                'current_period_ends_at' => $end,
                'status_reason' => null,
            ])->save();

            Audit::log('payment.verified', "Payment {$payment->reference} of ".self::inr($payment->total)." verified; paid until {$end->format('d M Y')}", $company, [
                'payment_id' => $payment->id,
                'plan' => $payment->plan_name,
                'period_end' => $end->toDateString(),
            ]);
        });

        if ($notify) {
            SubscriptionNotice::sendToGroup($payment->company, SubscriptionNotice::PAYMENT_VERIFIED, $payment);
        }

        return $payment->refresh();
    }

    public static function inr(int $paise): string
    {
        return '₹'.number_format($paise / 100, $paise % 100 === 0 ? 0 : 2);
    }
}
