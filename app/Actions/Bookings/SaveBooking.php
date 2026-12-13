<?php

namespace App\Actions\Bookings;

use App\Actions\Properties\ChangePropertyStatus;
use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\BookingActivityType;
use App\Enums\BookingStatus;
use App\Enums\PropertyStatus;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\References;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Creating and changing a sale. The unit follows the sale: booking one marks it
 * Booked against that customer, and registering it marks it Sold.
 */
final class SaveBooking
{
    public function __construct(
        private ChangePropertyStatus $propertyStatus,
        private BookingPayments $payments,
        private WhatsAppService $whatsapp,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $by): Booking
    {
        $booking = DB::transaction(function () use ($data, $by): Booking {
            $property = Property::query()->visibleTo($by)->findOrFail((int) $data['property_id']);

            $booking = new Booking;
            $booking->company_id = $by->company_id;
            $booking->reference = References::next(Booking::class, $by->company_id, 'BKG');
            $booking->created_by = $by->id;
            // The unit's own project wins, so a sale always files under the right one.
            $booking->project_id = $property->project_id ?? CurrentProject::id();
            $this->fill($booking, $data);
            $booking->save();

            $booking->log(BookingActivityType::Created, $by, null, [
                'reference' => $booking->reference,
                'net_value' => $booking->net_value,
            ]);

            $this->syncProperty($booking, $by);
            $this->payments->syncToken($booking, $by);

            return $booking;
        });

        $this->whatsapp->bookingConfirmed($booking);

        return $booking;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Booking $booking, array $data, User $by): Booking
    {
        return DB::transaction(function () use ($booking, $data, $by): Booking {
            $wasStatus = $booking->status;
            $wasDiscount = $booking->discount;

            $this->fill($booking, $data);
            $booking->save();

            if ($booking->status !== $wasStatus) {
                $booking->log(BookingActivityType::StatusChanged, $by, null, [
                    'from' => $wasStatus->value,
                    'to' => $booking->status->value,
                ]);
            } else {
                $booking->log(BookingActivityType::Updated, $by);
            }

            if ($booking->discount !== $wasDiscount) {
                $booking->log(BookingActivityType::DiscountChanged, $by, $booking->discount_reason, [
                    'from' => $wasDiscount,
                    'to' => $booking->discount,
                ]);
            }

            $this->syncProperty($booking, $by);
            $this->payments->syncToken($booking, $by);

            return $booking;
        });
    }

    /**
     * Cancel a sale, note why, and free the unit for someone else.
     */
    public function cancel(Booking $booking, string $reason, ?int $refund, ?string $refundedOn, User $by): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $refund, $refundedOn, $by): Booking {
            $booking->status = BookingStatus::Cancelled;
            $booking->cancelled_on = now();
            $booking->cancellation_reason = $reason;
            $booking->refund_amount = $refund;
            $booking->refunded_on = $refund === null ? null : ($refundedOn ? CarbonImmutable::parse($refundedOn) : now());
            $booking->save();

            $booking->log(BookingActivityType::Cancelled, $by, $reason);

            if ($refund !== null) {
                $booking->log(BookingActivityType::Refunded, $by, null, ['amount' => $refund]);
            }

            $property = $booking->property;

            if ($property !== null && $property->deal_customer_id === $booking->customer_id) {
                $this->propertyStatus->handle($property, PropertyStatus::Available, $by, "Booking {$booking->reference} cancelled.");
            }

            return $booking;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(Booking $booking, array $data): void
    {
        foreach ([
            'property_id', 'customer_id', 'lead_id', 'status', 'booked_on',
            'agreement_value', 'discount', 'discount_reason', 'other_charges',
            'token_amount', 'token_paid_on', 'token_mode', 'token_reference',
            'agreement_on', 'agreement_number', 'registered_on',
            'notes', 'assigned_to',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $booking->{$field} = $data[$field];
            }
        }

        $booking->discount ??= 0;
        $booking->other_charges ??= 0;
        $booking->net_value = Booking::netOf(
            (int) $booking->agreement_value,
            (int) $booking->discount,
            (int) $booking->other_charges,
        );
    }

    /** Keep the unit's own status and buyer in step with the sale. */
    private function syncProperty(Booking $booking, User $by): void
    {
        $property = $booking->property()->first();

        if ($property === null || ! $booking->status->isLive()) {
            return;
        }

        $wanted = $booking->status->isComplete() ? PropertyStatus::Sold : PropertyStatus::Booked;

        if ($property->status === $wanted && $property->deal_customer_id === $booking->customer_id) {
            return;
        }

        $this->propertyStatus->handle(
            $property,
            $wanted,
            $by,
            "Booking {$booking->reference}.",
            $booking->customer()->first(),
        );
    }
}
