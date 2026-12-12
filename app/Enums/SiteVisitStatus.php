<?php

namespace App\Enums;

/** Scheduled until someone records how it went. */
enum SiteVisitStatus: string
{
    use HasOptions;

    case Scheduled = 'scheduled';
    case Done = 'done';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Done => 'Visited',
            self::NoShow => 'Did not come',
            self::Cancelled => 'Cancelled',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'tide',
            self::Done => 'shoal',
            self::NoShow => 'amber',
            self::Cancelled => 'neutral',
        };
    }
}
