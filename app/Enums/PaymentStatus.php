<?php

namespace App\Enums;

/**
 * UPI payments from the subscription page: Awaiting payment (QR shown) ->
 * Submitted (the group entered the UTR) -> Verified or Rejected by the super admin.
 * Payments the super admin records are Verified at once.
 */
enum PaymentStatus: string
{
    use HasOptions;

    case Awaiting = 'awaiting';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Awaiting => 'Awaiting payment',
            self::Submitted => 'Waiting for verification',
            self::Verified => 'Paid',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Awaiting => 'neutral',
            self::Submitted => 'amber',
            self::Verified => 'shoal',
            self::Rejected => 'coral',
            self::Cancelled => 'neutral',
        };
    }
}
