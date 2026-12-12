<?php

namespace App\Enums;

/** What a business expense was for. Site costs live in Construction. */
enum ExpenseCategory: string
{
    use HasOptions;

    case Marketing = 'marketing';
    case Brokerage = 'brokerage';
    case Salaries = 'salaries';
    case Rent = 'rent';
    case Utilities = 'utilities';
    case Travel = 'travel';
    case Office = 'office';
    case Legal = 'legal';
    case Software = 'software';
    case Hospitality = 'hospitality';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Marketing => 'Marketing and ads',
            self::Brokerage => 'Brokerage and commission',
            self::Salaries => 'Salaries and incentives',
            self::Rent => 'Office rent',
            self::Utilities => 'Electricity, phone and internet',
            self::Travel => 'Travel and fuel',
            self::Office => 'Office supplies',
            self::Legal => 'Legal and registration fees',
            self::Software => 'Software and subscriptions',
            self::Hospitality => 'Client hospitality',
            self::Other => 'Other',
        };
    }
}
