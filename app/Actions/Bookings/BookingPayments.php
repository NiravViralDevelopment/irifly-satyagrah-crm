<?php

namespace App\Actions\Bookings;

use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\BookingActivityType;
use App\Enums\PaymentMode;
use App\Enums\ReceiptStatus;
use App\Models\Booking;
use App\Models\BookingInstallment;
use App\Models\BookingPayment;
use App\Models\User;
use App\Support\References;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Money received against a sale, and the schedule it falls due on. Every change
 * lands in the sale's history.
 */
final class BookingPayments
{
    public function __construct(private WhatsAppService $whatsapp) {}

    /**
     * @param  array{amount: int, paid_on: string, mode: string, instrument?: string|null, bank?: string|null, status?: string|null, notes?: string|null}  $data  amount in paise
     */
    public function record(Booking $booking, array $data, User $by, bool $isToken = false): BookingPayment
    {
        $payment = DB::transaction(function () use ($booking, $data, $by, $isToken): BookingPayment {
            $payment = new BookingPayment([
                'booking_id' => $booking->id,
                'amount' => $data['amount'],
                'paid_on' => CarbonImmutable::parse($data['paid_on']),
                'mode' => PaymentMode::from($data['mode']),
                'instrument' => $data['instrument'] ?? null,
                'bank' => $data['bank'] ?? null,
                // A cheque or draft waits to clear; anything else has arrived.
                'status' => ReceiptStatus::tryFrom((string) ($data['status'] ?? ''))
                    ?? (in_array($data['mode'], [PaymentMode::Cheque->value, PaymentMode::DemandDraft->value], true)
                        ? ReceiptStatus::Pending
                        : ReceiptStatus::Cleared),
                'is_token' => $isToken,
                'notes' => $data['notes'] ?? null,
                'created_by' => $by->id,
            ]);
            $payment->company_id = $booking->company_id;
            $payment->reference = References::next(BookingPayment::class, $booking->company_id, 'RCT');
            $payment->save();

            $booking->log(BookingActivityType::PaymentRecorded, $by, $payment->notes, [
                'payment_id' => $payment->id,
                'reference' => $payment->reference,
                'amount' => $payment->amount,
                'mode' => $payment->mode->value,
            ]);

            return $payment;
        });

        // The token is part of the booking confirmation; later payments get their own receipt.
        if (! $isToken) {
            $this->whatsapp->paymentReceived($payment);
        }

        return $payment;
    }

    public function setStatus(BookingPayment $payment, ReceiptStatus $status, User $by): BookingPayment
    {
        if ($payment->status === $status) {
            return $payment;
        }

        $from = $payment->status;
        $payment->status = $status;
        $payment->save();

        $payment->booking?->log(BookingActivityType::PaymentStatusChanged, $by, null, [
            'reference' => $payment->reference,
            'amount' => $payment->amount,
            'from' => $from->value,
            'to' => $status->value,
        ]);

        return $payment;
    }

    /** Remove a receipt entered by mistake. Removing the token clears it on the sale too. */
    public function remove(BookingPayment $payment, User $by): void
    {
        DB::transaction(function () use ($payment, $by): void {
            $booking = $payment->booking;

            if ($booking !== null && $payment->is_token) {
                $booking->forceFill([
                    'token_amount' => null,
                    'token_paid_on' => null,
                    'token_mode' => null,
                    'token_reference' => null,
                ])->save();
            }

            $booking?->log(BookingActivityType::PaymentRemoved, $by, null, [
                'reference' => $payment->reference,
                'amount' => $payment->amount,
            ]);

            $payment->delete();
        });
    }

    /**
     * Keep the token receipt in step with the token fields on the sale.
     */
    public function syncToken(Booking $booking, User $by): void
    {
        $token = BookingPayment::query()->where('booking_id', $booking->id)->where('is_token', true)->first();
        $amount = (int) ($booking->token_amount ?? 0);
        $paidOn = $booking->token_paid_on;
        $mode = $booking->token_mode;

        if ($amount <= 0 || $paidOn === null || $mode === null) {
            if ($token !== null) {
                $booking->log(BookingActivityType::PaymentRemoved, $by, null, ['reference' => $token->reference, 'amount' => $token->amount]);
                $token->delete();
            }

            return;
        }

        if ($token === null) {
            $this->record($booking, [
                'amount' => $amount,
                'paid_on' => $paidOn->toDateString(),
                'mode' => $mode->value,
                'instrument' => $booking->token_reference,
                'notes' => 'Token',
            ], $by, isToken: true);

            return;
        }

        $token->fill([
            'amount' => $amount,
            'paid_on' => $paidOn,
            'mode' => $mode,
            'instrument' => $booking->token_reference,
        ]);

        if ($token->isDirty()) {
            $token->save();
        }
    }

    /**
     * Replace the sale's schedule.
     *
     * @param  list<array{label: string, amount: int, due_on: string|null}>  $rows  amounts in paise
     */
    public function setSchedule(Booking $booking, array $rows, User $by): void
    {
        DB::transaction(function () use ($booking, $rows, $by): void {
            BookingInstallment::query()->where('booking_id', $booking->id)->delete();

            foreach ($rows as $position => $row) {
                $installment = new BookingInstallment([
                    'booking_id' => $booking->id,
                    'label' => $row['label'],
                    'amount' => $row['amount'],
                    'due_on' => $row['due_on'] === null ? null : CarbonImmutable::parse($row['due_on']),
                    'position' => $position,
                ]);
                $installment->company_id = $booking->company_id;
                $installment->save();
            }

            $booking->log(BookingActivityType::ScheduleChanged, $by, null, [
                'instalments' => count($rows),
                'total' => array_sum(array_column($rows, 'amount')),
            ]);
        });
    }
}
