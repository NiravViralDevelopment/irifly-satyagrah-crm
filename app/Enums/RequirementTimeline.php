<?php

namespace App\Enums;

/** How soon the customer wants to close. */
enum RequirementTimeline: string
{
    use HasOptions;

    case Immediate = 'immediate';
    case ThreeMonths = 'within_3_months';
    case SixMonths = 'within_6_months';
    case Year = 'within_a_year';
    case Exploring = 'exploring';

    public function label(): string
    {
        return match ($this) {
            self::Immediate => 'Immediately',
            self::ThreeMonths => 'Within 3 months',
            self::SixMonths => 'Within 6 months',
            self::Year => 'Within a year',
            self::Exploring => 'Just exploring',
        };
    }
}
