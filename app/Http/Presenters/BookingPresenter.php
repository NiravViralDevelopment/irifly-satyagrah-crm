<?php

namespace App\Http\Presenters;

use App\Enums\BookingActivityType;
use App\Enums\BookingStatus;
use App\Enums\PaymentMode;
use App\Enums\ReceiptStatus;
use App\Models\Booking;
use App\Models\BookingActivity;
use App\Models\BookingInstallment;
use App\Models\BookingPayment;
use App\Support\BookingLedger;
use App\Support\ProjectNames;

/**
 * Shapes sales for the React pages (resources/js/types/crm.ts).
 */
final class BookingPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Booking $b): array
    {
        return [
            'id' => $b->id,
            'reference' => $b->reference,
            'status' => ['value' => $b->status->value, 'label' => $b->status->label(), 'tone' => $b->status->tone()],
            'bookedOn' => $b->booked_on->toDateString(),
            'project' => ProjectNames::ref($b->project_id),
            'unit' => $b->property ? [
                'id' => $b->property->id,
                'reference' => $b->property->reference,
                'name' => $b->property->name,
                'unitNumber' => $b->property->unit_number,
                'locality' => $b->property->locality,
            ] : null,
            'customer' => $b->customer ? [
                'id' => $b->customer->id,
                'name' => $b->customer->name,
                'mobile' => $b->customer->mobile,
            ] : null,
            'agreementValue' => $b->agreement_value,
            'discount' => $b->discount,
            'otherCharges' => $b->other_charges,
            'netValue' => $b->net_value,
            'tokenAmount' => $b->token_amount,
            'assignee' => $b->assignee ? LeadPresenter::agent($b->assignee) : null,
            'createdAt' => $b->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Booking $b): array
    {
        return [
            ...self::summary($b),
            'leadId' => $b->lead_id,
            'discountReason' => $b->discount_reason,
            'tokenPaidOn' => $b->token_paid_on?->toDateString(),
            'tokenMode' => $b->token_mode ? ['value' => $b->token_mode->value, 'label' => $b->token_mode->label()] : null,
            'tokenReference' => $b->token_reference,
            'agreementOn' => $b->agreement_on?->toDateString(),
            'agreementNumber' => $b->agreement_number,
            'registeredOn' => $b->registered_on?->toDateString(),
            'cancelledOn' => $b->cancelled_on?->toDateString(),
            'cancellationReason' => $b->cancellation_reason,
            'refundAmount' => $b->refund_amount,
            'refundedOn' => $b->refunded_on?->toDateString(),
            'notes' => $b->notes,
            'creator' => $b->creator ? LeadPresenter::agent($b->creator) : null,
            'updatedAt' => $b->updated_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function payment(BookingPayment $p): array
    {
        return [
            'id' => $p->id,
            'reference' => $p->reference,
            'amount' => $p->amount,
            'paidOn' => $p->paid_on->toDateString(),
            'mode' => ['value' => $p->mode->value, 'label' => $p->mode->label()],
            'instrument' => $p->instrument,
            'bank' => $p->bank,
            'status' => ['value' => $p->status->value, 'label' => $p->status->label(), 'tone' => $p->status->tone()],
            'isToken' => $p->is_token,
            'notes' => $p->notes,
            'by' => $p->creator?->name,
        ];
    }

    /**
     * Paid, balance, overdue and each instalment's state, for a sale whose
     * payments and instalments are loaded.
     *
     * @return array<string, mixed>
     */
    public static function ledger(Booking $b, string $today): array
    {
        $payments = $b->relationLoaded('payments') ? $b->payments : $b->payments()->get();
        $installments = $b->relationLoaded('installments') ? $b->installments : $b->installments()->get();

        return BookingLedger::of(
            $b->net_value,
            (int) $payments->filter(fn (BookingPayment $p): bool => $p->status === ReceiptStatus::Cleared)->sum('amount'),
            (int) $payments->filter(fn (BookingPayment $p): bool => $p->status === ReceiptStatus::Pending)->sum('amount'),
            array_values($installments->map(fn (BookingInstallment $i): array => [
                'label' => $i->label,
                'amount' => $i->amount,
                'due_on' => $i->due_on?->toDateString(),
            ])->all()),
            $today,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function activity(BookingActivity $a): array
    {
        $meta = $a->meta ?? [];

        return [
            'id' => $a->id,
            'type' => $a->type->value,
            'title' => self::title($a->type, $meta),
            'body' => $a->body,
            'by' => $a->user?->name,
            'at' => $a->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array{statuses: list<array{value: string, label: string}>, modes: list<array{value: string, label: string}>, receiptStatuses: list<array{value: string, label: string}>}
     */
    public static function options(): array
    {
        return [
            'statuses' => BookingStatus::options(),
            'modes' => PaymentMode::options(),
            'receiptStatuses' => ReceiptStatus::options(),
        ];
    }

    /** "₹5,00,000" from paise, for history lines. */
    private static function rupees(mixed $paise): string
    {
        $r = intdiv((int) $paise, 100);
        $s = (string) $r;

        if (strlen($s) > 3) {
            $last = substr($s, -3);
            $rest = substr($s, 0, -3);
            $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last;
        }

        return '₹'.$s;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private static function title(BookingActivityType $type, array $meta): string
    {
        return match ($type) {
            BookingActivityType::Created => 'Sale recorded',
            BookingActivityType::Updated => 'Sale edited',
            BookingActivityType::StatusChanged => 'Marked as '.mb_strtolower(BookingStatus::tryFrom((string) ($meta['to'] ?? ''))?->label() ?? 'changed'),
            BookingActivityType::TokenRecorded => 'Token recorded',
            BookingActivityType::DiscountChanged => 'Discount changed',
            BookingActivityType::Cancelled => 'Sale cancelled',
            BookingActivityType::Refunded => 'Refund recorded',
            BookingActivityType::Assigned => 'Sales person changed',
            BookingActivityType::NoteAdded => 'Note added',
            BookingActivityType::PaymentRecorded => 'Payment received: '.self::rupees($meta['amount'] ?? 0).(isset($meta['reference']) ? ', '.$meta['reference'] : ''),
            BookingActivityType::PaymentStatusChanged => ($meta['reference'] ?? 'Receipt').' marked '.mb_strtolower(ReceiptStatus::tryFrom((string) ($meta['to'] ?? ''))?->label() ?? 'changed'),
            BookingActivityType::PaymentRemoved => ($meta['reference'] ?? 'Receipt').' removed',
            BookingActivityType::ScheduleChanged => 'Payment schedule set: '.((int) ($meta['instalments'] ?? 0)).' instalments',
            BookingActivityType::SignatureRequested => 'Booking form sent to '.($meta['to'] ?? 'the buyer').' to sign'.(($meta['whatsapp'] ?? false) ? ' on WhatsApp' : ''),
            BookingActivityType::Signed => 'Booking form signed by '.($meta['name'] ?? 'the buyer'),
            BookingActivityType::SignatureCancelled => 'Signing link cancelled',
        };
    }
}
