<?php

namespace App\Enums;

/** Where a WhatsApp message has got to, as WhatsApp reports it. */
enum WhatsAppStatus: string
{
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Sent',
            self::Delivered => 'Delivered',
            self::Read => 'Read',
            self::Failed => 'Failed',
        };
    }

    /** Later states never move back to earlier ones when updates arrive out of order. */
    public function rank(): int
    {
        return match ($this) {
            self::Failed => 0,
            self::Sent => 1,
            self::Delivered => 2,
            self::Read => 3,
        };
    }
}
