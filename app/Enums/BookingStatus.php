<?php

namespace App\Enums;

/** Where a sale stands: booked on a token, then agreement, then registry. */
enum BookingStatus: string
{
    use HasOptions;

    case Booked = 'booked';
    case AgreementSigned = 'agreement_signed';
    case Registered = 'registered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::AgreementSigned => 'Agreement signed',
            self::Registered => 'Registered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Booked => 'amber',
            self::AgreementSigned => 'tide',
            self::Registered => 'shoal',
            self::Cancelled => 'coral',
        };
    }

    /** A live sale still counts towards sales figures; a cancelled one does not. */
    public function isLive(): bool
    {
        return $this !== self::Cancelled;
    }

    /** The unit is the customer's only once the registry is done. */
    public function isComplete(): bool
    {
        return $this === self::Registered;
    }
}
