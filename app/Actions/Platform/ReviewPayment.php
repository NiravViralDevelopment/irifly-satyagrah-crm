<?php

namespace App\Actions\Platform;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\SubscriptionNotice;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/** The group says it has paid (with the UPI reference), and the super admin confirms or rejects it. */
final class ReviewPayment
{
    public function __construct(private ApplyPayment $apply) {}

    public function submit(Payment $payment, string $transactionReference, ?UploadedFile $proof, User $by): Payment
    {
        if (! in_array($payment->status, [PaymentStatus::Awaiting, PaymentStatus::Rejected], true)) {
            throw new InvalidArgumentException('This payment has already been submitted.');
        }

        $reused = Payment::query()
            ->whereKeyNot($payment->id)
            ->where('transaction_reference', strtoupper($transactionReference))
            ->whereIn('status', [PaymentStatus::Submitted, PaymentStatus::Verified])
            ->exists();

        if ($reused) {
            throw new InvalidArgumentException('This UPI reference was already used for another payment. Check the number in your UPI app.');
        }

        $path = $proof?->storeAs(
            "payments/{$payment->company_id}",
            $payment->reference.'-'.now()->format('YmdHis').'.'.($proof?->guessExtension() ?? 'jpg'),
            ['disk' => 'local'],
        );

        $payment->forceFill([
            'status' => PaymentStatus::Submitted,
            'transaction_reference' => strtoupper($transactionReference),
            'proof_path' => $path ?: $payment->proof_path,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ])->save();

        Audit::log('payment.submitted', "{$by->name} submitted UPI reference for {$payment->reference}", $payment->company, ['payment_id' => $payment->id]);

        return $payment;
    }

    public function verify(Payment $payment, User $by, ?string $paidOn = null): Payment
    {
        if ($payment->status === PaymentStatus::Verified) {
            throw new InvalidArgumentException('This payment is already verified.');
        }

        if ($paidOn !== null) {
            $payment->paid_at = CarbonImmutable::parse($paidOn);
        }

        return $this->apply->handle($payment, $by);
    }

    public function reject(Payment $payment, string $reason, User $by): Payment
    {
        if ($payment->status === PaymentStatus::Verified) {
            throw new InvalidArgumentException('A verified payment cannot be rejected.');
        }

        $payment->forceFill([
            'status' => PaymentStatus::Rejected,
            'rejection_reason' => $reason,
            'verified_by' => $by->id,
            'verified_at' => now(),
        ])->save();

        Audit::log('payment.rejected', "Payment {$payment->reference} rejected: {$reason}", $payment->company, ['payment_id' => $payment->id]);
        SubscriptionNotice::sendToGroup($payment->company, SubscriptionNotice::PAYMENT_REJECTED, $payment);

        return $payment;
    }
}
