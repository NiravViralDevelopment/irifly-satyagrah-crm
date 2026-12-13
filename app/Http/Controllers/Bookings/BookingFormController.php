<?php

namespace App\Http\Controllers\Bookings;

use App\Enums\ReceiptStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingInstallment;
use App\Models\BookingPayment;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The booking form for a sale, filled in from the booking record and laid
 * out to print or save as PDF for the buyer to sign. Nothing is typed twice.
 */
class BookingFormController extends Controller
{
    public function __invoke(Request $request, Booking $booking): Response
    {
        Gate::authorize('view', $booking);
        $booking->load(['property', 'customer', 'assignee', 'payments', 'installments']);
        $company = $request->user()->company;
        $project = $booking->project_id !== null ? Project::query()->find($booking->project_id) : null;
        $unit = $booking->property;
        $buyer = $booking->customer;

        return Inertia::render('bookings/print', [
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
        ]);
    }
}
