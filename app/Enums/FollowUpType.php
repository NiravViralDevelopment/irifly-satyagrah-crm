<?php

namespace App\Enums;

/** How a follow-up is meant to happen. Site visits have their own module. */
enum FollowUpType: string
{
    use HasOptions;

    case Call = 'call';
    case WhatsApp = 'whatsapp';
    case Meeting = 'meeting';
    case Email = 'email';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Call => 'Call',
            self::WhatsApp => 'WhatsApp',
            self::Meeting => 'Meeting',
            self::Email => 'Email',
            self::Other => 'Other',
        };
    }
}
