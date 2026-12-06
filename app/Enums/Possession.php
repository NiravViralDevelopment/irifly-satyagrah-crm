<?php

namespace App\Enums;

enum Possession: string
{
    use HasOptions;

    case Ready = 'ready';
    case UnderConstruction = 'under_construction';

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'Ready to move',
            self::UnderConstruction => 'Under construction',
        };
    }
}
