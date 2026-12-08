<?php

namespace App\Enums;

/** Whether a firm does work on site or supplies material to it. */
enum PartyKind: string
{
    use HasOptions;

    case Contractor = 'contractor';
    case Vendor = 'vendor';

    public function label(): string
    {
        return match ($this) {
            self::Contractor => 'Contractor',
            self::Vendor => 'Vendor',
        };
    }

    /** What the firm is for, in a sentence. */
    public function description(): string
    {
        return match ($this) {
            self::Contractor => 'Does work on site: civil, plumbing, electrical and the rest.',
            self::Vendor => 'Supplies material: cement, steel, tiles and the rest.',
        };
    }
}
