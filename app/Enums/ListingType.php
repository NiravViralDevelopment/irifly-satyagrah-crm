<?php

namespace App\Enums;

/** How a property is offered. */
enum ListingType: string
{
    use HasOptions;

    case Sell = 'sell';
    case Rent = 'rent';
    case Lease = 'lease';

    public function label(): string
    {
        return match ($this) {
            self::Sell => 'For sale',
            self::Rent => 'For rent',
            self::Lease => 'For lease',
        };
    }

    /** Rent and lease prices are per month. */
    public function isMonthly(): bool
    {
        return $this !== self::Sell;
    }

    public function priceLabel(): string
    {
        return match ($this) {
            self::Sell => 'Price',
            self::Rent => 'Monthly rent',
            self::Lease => 'Monthly lease rent',
        };
    }

    /** The customer intent that looks for this kind of listing. */
    public function matchingIntent(): RequirementIntent
    {
        return $this === self::Sell ? RequirementIntent::Buy : RequirementIntent::Rent;
    }

    /** The status a listing moves to when the deal is done. */
    public function closedStatus(): PropertyStatus
    {
        return $this === self::Sell ? PropertyStatus::Sold : PropertyStatus::Rented;
    }
}
