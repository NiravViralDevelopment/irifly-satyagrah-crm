<?php

namespace App\Enums;

enum PropertyStatus: string
{
    use HasOptions;

    case Available = 'available';
    case Booked = 'booked';
    case Sold = 'sold';
    case Rented = 'rented';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Booked => 'Booked',
            self::Sold => 'Sold',
            self::Rented => 'Rented',
            self::Withdrawn => 'Withdrawn',
        };
    }

    /** Shoal (teal) marks realised value only: sold and rented. */
    public function tone(): string
    {
        return match ($this) {
            self::Available => 'tide',
            self::Booked => 'amber',
            self::Sold, self::Rented => 'shoal',
            self::Withdrawn => 'neutral',
        };
    }

    /** Booked, sold and rented listings record which customer took them. */
    public function needsCustomer(): bool
    {
        return in_array($this, [self::Booked, self::Sold, self::Rented], true);
    }

    /** "Sold to", "Booked by", "Rented to" for the customer's name. */
    public function customerLabel(): ?string
    {
        return match ($this) {
            self::Booked => 'Booked by',
            self::Sold => 'Sold to',
            self::Rented => 'Rented to',
            default => null,
        };
    }

    /** Still on the market, so it can be offered to customers. */
    public function isOpen(): bool
    {
        return $this === self::Available;
    }

    /**
     * @return list<array{value: string, label: string, tone: string}>
     */
    public static function optionsWithTone(): array
    {
        return array_map(
            fn (self $s): array => ['value' => $s->value, 'label' => $s->label(), 'tone' => $s->tone()],
            self::cases(),
        );
    }
}
