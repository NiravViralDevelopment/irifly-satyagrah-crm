<?php

namespace App\Enums;

enum PreferredContact: string
{
    use HasOptions;

    case Call = 'call';
    case WhatsApp = 'whatsapp';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::Call => 'Phone call',
            self::WhatsApp => 'WhatsApp',
            self::Email => 'Email',
        };
    }
}
