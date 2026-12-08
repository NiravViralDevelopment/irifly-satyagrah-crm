<?php

namespace App\Enums;

/** How a quality check turned out. */
enum InspectionResult: string
{
    use HasOptions;

    case Pending = 'pending';
    case Passed = 'passed';
    case Rework = 'rework';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting check',
            self::Passed => 'Passed',
            self::Rework => 'Rework needed',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'neutral',
            self::Passed => 'shoal',
            self::Rework => 'amber',
            self::Failed => 'coral',
        };
    }

    /** A check that still needs someone to act on it. */
    public function needsAction(): bool
    {
        return $this === self::Rework || $this === self::Failed || $this === self::Pending;
    }
}
