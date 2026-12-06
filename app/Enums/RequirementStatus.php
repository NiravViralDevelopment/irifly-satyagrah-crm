<?php

namespace App\Enums;

enum RequirementStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Fulfilled = 'fulfilled';
    case Dropped = 'dropped';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Fulfilled => 'Fulfilled',
            self::Dropped => 'Dropped',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'tide',
            self::Fulfilled => 'shoal',
            self::Dropped => 'neutral',
        };
    }
}
