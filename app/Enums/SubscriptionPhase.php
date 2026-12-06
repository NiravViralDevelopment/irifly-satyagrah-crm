<?php

namespace App\Enums;

/** Where a group's subscription stands today. */
enum SubscriptionPhase: string
{
    case Unpaid = 'unpaid';
    case Active = 'active';
    case Grace = 'grace';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Awaiting first payment',
            self::Active => 'Active',
            self::Grace => 'Payment due',
            self::Expired => 'Expired',
            self::Suspended => 'Suspended',
            self::Cancelled => 'Cancelled',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'shoal',
            self::Unpaid, self::Grace => 'amber',
            self::Expired, self::Suspended => 'coral',
            self::Cancelled => 'neutral',
        };
    }

    /** Whether the group's people can use the CRM. */
    public function allowsAccess(): bool
    {
        return in_array($this, [self::Active, self::Grace], true);
    }

    /** Whether the group's owner should be sent to pay. */
    public function needsPayment(): bool
    {
        return in_array($this, [self::Unpaid, self::Expired], true);
    }
}
