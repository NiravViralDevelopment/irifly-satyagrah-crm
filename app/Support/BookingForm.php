<?php

namespace App\Support;

use App\Enums\ReceiptStatus;
use App\Models\Booking;
use App\Models\BookingInstallment;
use App\Models\BookingPayment;
use App\Models\Company;
use App\Models\Project;

/**
 * The booking form's contents, filled in from the sale: for the printable
 * page, the buyer's signing page and the signed PDF. The fingerprint covers
 * what the buyer agrees to, so a link sent before the sale changed cannot
 * be signed.
 */
final class BookingForm
{
    /**
     * @return array<string, mixed>
     */
    public static function data(Booking $booking, ?Company $company): array
    {
        $booking->loadMissing(['property', 'customer', 'assignee', 'payments', 'installments']);
        $project = $booking->project_id !== null ? Project::query()->withoutGlobalScopes()->find($booking->project_id) : null;
        $unit = $booking->property;
        $buyer = $booking->customer;

        return [
            'company' => [
                'name' => $company?->name,
                'logo' => $company?->logoUrl(),
                'address' => $company?->address,
                'phone' => $company?->phone,
                'email' => $company?->email,
            ],
            'project' => $project ? [
                'name' => $project->name,
                'address' => implode(', ', array_filter([$project->address, $project->locality, $project->city])) ?: null,
                'rera' => $project->rera_number,
            ] : null,
            'booking' => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'status' => $booking->status->label(),
                'cancelled' => $booking->cancelled_on !== null,
                'bookedOn' => $booking->booked_on->toDateString(),
                'agreementValue' => $booking->agreement_value,
                'discount' => $booking->discount,
                'discountReason' => $booking->discount_reason,
                'otherCharges' => $booking->other_charges,
                'netValue' => $booking->net_value,
                'token' => $booking->token_amount ? [
                    'amount' => $booking->token_amount,
                    'paidOn' => $booking->token_paid_on?->toDateString(),
                    'mode' => $booking->token_mode?->label(),
                    'reference' => $booking->token_reference,
                ] : null,
                'agreementNumber' => $booking->agreement_number,
                'notes' => $booking->notes,
                'salesperson' => $booking->assignee?->name,
            ],
            'unit' => $unit ? [
                'name' => $unit->name,
                'reference' => $unit->reference,
                'unitNumber' => $unit->unit_number,
                'type' => $unit->property_type->label(),
                'bedrooms' => $unit->bedrooms,
                'area' => $unit->area !== null ? rtrim(rtrim((string) $unit->area, '0'), '.').' '.$unit->area_unit->label() : null,
                'floor' => $unit->floor,
                'facing' => $unit->facing?->label(),
                'parking' => $unit->parking,
                'rera' => $unit->rera_number,
                'address' => implode(', ', array_filter([$unit->address, $unit->locality, $unit->city, $unit->pincode])) ?: null,
            ] : null,
            'buyer' => $buyer ? [
                'name' => $buyer->name,
                'mobile' => $buyer->mobile,
                'alternateMobile' => $buyer->alternate_mobile,
                'email' => $buyer->email,
                'address' => implode(', ', array_filter([$buyer->address, $buyer->city, $buyer->pincode])) ?: null,
                'occupation' => implode(', ', array_filter([$buyer->occupation, $buyer->organisation])) ?: null,
                'dateOfBirth' => $buyer->date_of_birth?->toDateString(),
            ] : null,
            'schedule' => array_values($booking->installments->map(fn (BookingInstallment $i): array => [
                'label' => $i->label,
                'amount' => $i->amount,
                'dueOn' => $i->due_on?->toDateString(),
            ])->all()),
            'payments' => array_values($booking->payments
                ->filter(fn (BookingPayment $p): bool => $p->status !== ReceiptStatus::Bounced)
                ->sortBy('paid_on')
                ->map(fn (BookingPayment $p): array => [
                    'reference' => $p->reference,
                    'paidOn' => $p->paid_on->toDateString(),
                    'amount' => $p->amount,
                    'mode' => $p->mode->label(),
                    'instrument' => $p->instrument,
                    'cleared' => $p->status === ReceiptStatus::Cleared,
                ])->values()->all()),
        ];
    }

    /**
     * SHA-256 of what the buyer agrees to: the parties, the unit, the price,
     * the token and the schedule. Payments received later and the sale's
     * stage do not change it.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fingerprint(array $data): string
    {
        $booking = $data['booking'];
        unset($booking['status'], $booking['salesperson']);

        $agreed = [
            'company' => $data['company']['name'] ?? null,
            'project' => $data['project'],
            'booking' => $booking,
            'unit' => $data['unit'],
            'buyer' => $data['buyer'],
            'schedule' => $data['schedule'],
        ];

        return hash('sha256', (string) json_encode($agreed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
