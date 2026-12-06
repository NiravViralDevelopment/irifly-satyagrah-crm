<?php

namespace App\Enums;

/**
 * Subscription plans from the Irifly product plan. Prices are monthly, in rupees.
 * User limits can later be raised per company (the "Extra 5 users" add-on).
 */
enum Plan: string
{
    use HasOptions;

    case Starter = 'starter';
    case Business = 'business';
    case Enterprise = 'enterprise';

    public function label(): string
    {
        return match ($this) {
            self::Starter => 'Starter',
            self::Business => 'Business',
            self::Enterprise => 'Enterprise',
        };
    }

    public function monthlyPriceRupees(): int
    {
        return match ($this) {
            self::Starter => 1999,
            self::Business => 3999,
            self::Enterprise => 5999,
        };
    }

    /** Active users a company on this plan may have, owner included. */
    public function userLimit(): int
    {
        return match ($this) {
            self::Starter => 5,
            self::Business => 15,
            self::Enterprise => 30,
        };
    }
}
