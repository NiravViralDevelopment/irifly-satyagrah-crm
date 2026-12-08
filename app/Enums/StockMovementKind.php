<?php

namespace App\Enums;

/** Why stock moved. */
enum StockMovementKind: string
{
    use HasOptions;

    case Receipt = 'receipt';
    case Issue = 'issue';
    case Return_ = 'return';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Received',
            self::Issue => 'Issued',
            self::Return_ => 'Returned',
            self::Adjustment => 'Adjustment',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Receipt => 'shoal',
            self::Issue => 'tide',
            self::Return_ => 'amber',
            self::Adjustment => 'neutral',
        };
    }

    /** Whether the quantity entered adds to stock or takes from it. */
    public function direction(): int
    {
        return match ($this) {
            self::Receipt, self::Return_ => 1,
            self::Issue => -1,
            self::Adjustment => 0, // the sign is whatever was entered
        };
    }
}
