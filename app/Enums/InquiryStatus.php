<?php

namespace App\Enums;

/** New inquiries wait for a first reply; replying moves them to In progress. */
enum InquiryStatus: string
{
    use HasOptions;

    case New = 'new';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case NotInterested = 'not_interested';
    case Invalid = 'invalid';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
            self::NotInterested => 'Not interested',
            self::Invalid => 'Invalid',
        };
    }

    /** Amber marks inquiries still waiting for a reply. */
    public function tone(): string
    {
        return match ($this) {
            self::New => 'amber',
            self::InProgress => 'tide',
            default => 'neutral',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::New || $this === self::InProgress;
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
