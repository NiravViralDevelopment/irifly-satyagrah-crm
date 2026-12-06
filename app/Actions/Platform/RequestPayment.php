<?php

namespace App\Actions\Platform;

use App\Enums\BillingCycle;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;

/**
 * A group chooses a plan on its Subscription page: Irifly prepares a payment
 * with GST and shows its UPI QR. Older unpaid requests are cancelled.
 */
final class RequestPayment
{
    public function handle(Company $company, Plan $plan, BillingCycle $cycle, User $by): Payment
    {
        return PaymentQuote::transaction(function () use ($company, $plan, $cycle, $by): Payment {
            Payment::query()
                ->where('company_id', $company->id)
                ->where('status', PaymentStatus::Awaiting)
                ->update(['status' => PaymentStatus::Cancelled]);

            return Payment::query()->create([
                'company_id' => $company->id,
                'reference' => PaymentQuote::nextReference(),
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'billing_cycle' => $cycle,
                ...PaymentQuote::for($plan, $cycle),
                'method' => PaymentMethod::UpiQr,
                'status' => PaymentStatus::Awaiting,
                'requested_by' => $by->id,
            ]);
        });
    }
}
