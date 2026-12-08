<?php

namespace App\Http\Presenters;

use App\Enums\BookingActivityType;
use App\Enums\BookingStatus;
use App\Enums\PaymentMode;
use App\Models\Booking;
use App\Models\BookingActivity;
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
     * @return array{statuses: list<array{value: string, label: string}>, modes: list<array{value: string, label: string}>}
     */
    public static function options(): array
    {
        return [
            'statuses' => BookingStatus::options(),
            'modes' => PaymentMode::options(),
        ];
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
        };
    }
}
