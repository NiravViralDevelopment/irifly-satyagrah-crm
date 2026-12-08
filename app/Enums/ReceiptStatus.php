<?php

namespace App\Enums;

/** Whether money received against a sale has actually arrived. */
enum ReceiptStatus: string
{
    use HasOptions;

    case Cleared = 'cleared';
    case Pending = 'pending';
    case Bounced = 'bounced';

    public function label(): string
    {
        return match ($this) {
            self::Cleared => 'Cleared',
            self::Pending => 'Awaiting clearance',
            self::Bounced => 'Bounced',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Cleared => 'shoal',
            self::Pending => 'amber',
            self::Bounced => 'coral',
        };
    }

    /** Only money that has cleared counts towards what has been paid. */
    public function counts(): bool
    {
        return $this === self::Cleared;
    }
}
