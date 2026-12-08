<?php

namespace App\Enums;

/** Where an order with a vendor has reached. */
enum PurchaseOrderStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Sent = 'sent';
    case PartReceived = 'part_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent to vendor',
            self::PartReceived => 'Part received',
            self::Received => 'Received',
            self::Cancelled => 'Cancelled',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Sent => 'tide',
            self::PartReceived => 'amber',
            self::Received => 'shoal',
            self::Cancelled => 'coral',
        };
    }

    /** An order still waiting on the vendor. */
    public function isOpen(): bool
    {
        return $this === self::Sent || $this === self::PartReceived;
    }

    /** Deliveries can only be taken against an order that is live. */
    public function canReceive(): bool
    {
        return $this !== self::Cancelled && $this !== self::Draft;
    }
}
