<?php

namespace App\Enums;

/** What the customer wants to do with a property. */
enum RequirementIntent: string
{
    use HasOptions;

    case Buy = 'buy';
    case Rent = 'rent';
    case Sell = 'sell';
    case RentOut = 'rent_out';

    public function label(): string
    {
        return match ($this) {
            self::Buy => 'Wants to buy',
            self::Rent => 'Wants to rent',
            self::Sell => 'Wants to sell',
            self::RentOut => 'Wants to rent out',
        };
    }

    /** Selling and renting out are about a property the customer owns. */
    public function isOffering(): bool
    {
        return $this === self::Sell || $this === self::RentOut;
    }

    /** What the money fields mean for this intent. */
    public function priceLabel(): string
    {
        return match ($this) {
            self::Buy => 'Budget',
            self::Rent => 'Monthly rent budget',
            self::Sell => 'Expected price',
            self::RentOut => 'Expected monthly rent',
        };
    }
}
