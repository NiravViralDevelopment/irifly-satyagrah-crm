<?php

namespace App\Enums;

/**
 * Lead pipeline: New → Contacted → Interested → Site visit → Negotiation → Converted, or Lost.
 */
enum LeadStatus: string
{
    use HasOptions;

    case New = 'new';
    case Contacted = 'contacted';
    case Interested = 'interested';
    case SiteVisit = 'site_visit';
    case Negotiation = 'negotiation';
    case Converted = 'converted';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::Interested => 'Interested',
            self::SiteVisit => 'Site visit',
            self::Negotiation => 'Negotiation',
            self::Converted => 'Converted',
            self::Lost => 'Lost',
        };
    }

    /** Badge tone from the Irifly design system. Shoal (teal) means realised value only. */
    public function tone(): string
    {
        return match ($this) {
            self::New, self::Lost => 'neutral',
            self::Converted => 'shoal',
            default => 'tide',
        };
    }

    public function isClosed(): bool
    {
        return $this === self::Converted || $this === self::Lost;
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
