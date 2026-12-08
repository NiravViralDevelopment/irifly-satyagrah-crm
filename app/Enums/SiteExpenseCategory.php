<?php

namespace App\Enums;

/** What a site expense was for. */
enum SiteExpenseCategory: string
{
    use HasOptions;

    case Material = 'material';
    case Labour = 'labour';
    case Equipment = 'equipment';
    case Transport = 'transport';
    case Utilities = 'utilities';
    case Permits = 'permits';
    case Professional = 'professional';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Material => 'Material',
            self::Labour => 'Labour',
            self::Equipment => 'Equipment hire',
            self::Transport => 'Transport',
            self::Utilities => 'Water and power',
            self::Permits => 'Permits and fees',
            self::Professional => 'Architect and consultants',
            self::Other => 'Other',
        };
    }
}
