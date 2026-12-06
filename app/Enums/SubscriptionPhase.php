<?php

namespace App\Enums;

/** Where a group's subscription stands today. */
enum SubscriptionPhase: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Grace = 'grace';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Free trial',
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
            self::Trial => 'tide',
            self::Grace => 'amber',
            self::Expired, self::Suspended => 'coral',
            self::Cancelled => 'neutral',
        };
    }

    /** Whether the group's people can use the CRM. */
    public function allowsAccess(): bool
    {
        return in_array($this, [self::Trial, self::Active, self::Grace], true);
    }
}
