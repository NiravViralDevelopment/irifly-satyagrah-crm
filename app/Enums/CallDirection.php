<?php

namespace App\Enums;

enum CallDirection: string
{
    use HasOptions;

    case Outbound = 'outbound';
    case Inbound = 'inbound';

    public function label(): string
    {
        return match ($this) {
            self::Outbound => 'Outgoing',
            self::Inbound => 'Incoming',
        };
    }
}
