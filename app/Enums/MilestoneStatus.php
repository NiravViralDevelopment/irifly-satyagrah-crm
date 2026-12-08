<?php

namespace App\Enums;

/** Where a stage of work has reached. */
enum MilestoneStatus: string
{
    use HasOptions;

    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not started',
            self::InProgress => 'In progress',
            self::OnHold => 'On hold',
            self::Done => 'Done',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::NotStarted => 'neutral',
            self::InProgress => 'tide',
            self::OnHold => 'amber',
            self::Done => 'shoal',
        };
    }

    /** Work that has not finished can run late. */
    public function isOpen(): bool
    {
        return $this !== self::Done;
    }
}
