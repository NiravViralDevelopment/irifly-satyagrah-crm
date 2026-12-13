<?php

namespace App\Enums;

/**
 * Where a call stands. Queued and in progress are live; the rest are final.
 * Missed is an incoming call nobody answered; no answer is an outgoing call
 * the customer did not pick up.
 */
enum CallStatus: string
{
    use HasOptions;

    case Queued = 'queued';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Missed = 'missed';
    case NoAnswer = 'no_answer';
    case Busy = 'busy';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Connecting',
            self::InProgress => 'On the call',
            self::Completed => 'Answered',
            self::Missed => 'Missed',
            self::NoAnswer => 'Not answered',
            self::Busy => 'Busy',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Queued, self::InProgress => 'tide',
            self::Completed => 'shoal',
            self::Missed => 'coral',
            self::NoAnswer, self::Busy => 'amber',
            self::Failed => 'neutral',
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Queued && $this !== self::InProgress;
    }

    /** @return list<self> */
    public static function live(): array
    {
        return [self::Queued, self::InProgress];
    }
}
