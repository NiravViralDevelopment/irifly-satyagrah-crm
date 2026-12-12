<?php

namespace App\Enums;

/** How keen the visitor seemed after seeing the site. */
enum VisitInterest: string
{
    use HasOptions;

    case Hot = 'hot';
    case Warm = 'warm';
    case Cold = 'cold';
    case NotInterested = 'not_interested';

    public function label(): string
    {
        return match ($this) {
            self::Hot => 'Ready to book',
            self::Warm => 'Interested',
            self::Cold => 'Still deciding',
            self::NotInterested => 'Not interested',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Hot => 'shoal',
            self::Warm => 'tide',
            self::Cold => 'amber',
            self::NotInterested => 'coral',
        };
    }
}
