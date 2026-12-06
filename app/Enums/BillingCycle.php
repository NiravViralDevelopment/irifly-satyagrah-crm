<?php

namespace App\Enums;

enum BillingCycle: string
{
    use HasOptions;

    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::Yearly => 'Yearly',
        };
    }

    public function months(): int
    {
        return $this === self::Monthly ? 1 : 12;
    }
}
