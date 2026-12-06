<?php

namespace App\Enums;

/** What the super admin set. Whether the group can work right now also depends on dates (see Support\Subscription). */
enum GroupStatus: string
{
    use HasOptions;

    case Trial = 'trial';
    case Active = 'active';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Free trial',
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Cancelled => 'Cancelled',
        };
    }
}
