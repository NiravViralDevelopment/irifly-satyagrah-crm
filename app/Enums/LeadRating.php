<?php

namespace App\Enums;

/** How likely a lead is to buy soon: the team's own sense, or set from a visit or call. */
enum LeadRating: string
{
    use HasOptions;

    case Hot = 'hot';
    case Warm = 'warm';
    case Cold = 'cold';

    /** Days without contact after which a rating is probably out of date. */
    public const STALE_DAYS = 21;

    public function label(): string
    {
        return match ($this) {
            self::Hot => 'Hot',
            self::Warm => 'Warm',
            self::Cold => 'Cold',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Hot => 'coral',
            self::Warm => 'amber',
            self::Cold => 'neutral',
        };
    }

    /** What a visit or call outcome says about the lead. */
    public static function fromInterest(VisitInterest $interest): self
    {
        return match ($interest) {
            VisitInterest::Hot => self::Hot,
            VisitInterest::Warm => self::Warm,
            VisitInterest::Cold, VisitInterest::NotInterested => self::Cold,
        };
    }

    /** One step cooler, for leads nobody has spoken to in a while. */
    public function cooler(): self
    {
        return match ($this) {
            self::Hot => self::Warm,
            self::Warm, self::Cold => self::Cold,
        };
    }

    /**
     * @return list<array{value: string, label: string, tone: string}>
     */
    public static function optionsWithTone(): array
    {
        return array_map(fn (self $r): array => ['value' => $r->value, 'label' => $r->label(), 'tone' => $r->tone()], self::cases());
    }
}
