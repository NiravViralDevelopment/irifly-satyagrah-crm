<?php

namespace App\Enums;

/** Area units used in Indian listings. Stored areas keep their unit; matching converts to sq ft. */
enum AreaUnit: string
{
    use HasOptions;

    case SqFt = 'sq_ft';
    case SqYd = 'sq_yd';
    case SqM = 'sq_m';
    case Guntha = 'guntha';
    case Acre = 'acre';
    case Hectare = 'hectare';

    public function label(): string
    {
        return match ($this) {
            self::SqFt => 'sq ft',
            self::SqYd => 'sq yd',
            self::SqM => 'sq m',
            self::Guntha => 'guntha',
            self::Acre => 'acre',
            self::Hectare => 'hectare',
        };
    }

    public function toSqFt(float $value): float
    {
        return $value * match ($this) {
            self::SqFt => 1.0,
            self::SqYd => 9.0,
            self::SqM => 10.7639,
            self::Guntha => 1089.0,
            self::Acre => 43560.0,
            self::Hectare => 107639.0,
        };
    }
}
