<?php

namespace App\Enums;

enum Furnishing: string
{
    use HasOptions;

    case Unfurnished = 'unfurnished';
    case SemiFurnished = 'semi_furnished';
    case FullyFurnished = 'fully_furnished';

    public function label(): string
    {
        return match ($this) {
            self::Unfurnished => 'Unfurnished',
            self::SemiFurnished => 'Semi-furnished',
            self::FullyFurnished => 'Fully furnished',
        };
    }
}
