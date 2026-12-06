<?php

namespace App\Enums;

/** What happened when the follow-up was done. */
enum FollowUpOutcome: string
{
    use HasOptions;

    case Interested = 'interested';
    case Spoke = 'spoke';
    case CallBack = 'call_back';
    case NotReachable = 'not_reachable';
    case NotInterested = 'not_interested';
    case WrongNumber = 'wrong_number';

    public function label(): string
    {
        return match ($this) {
            self::Interested => 'Interested',
            self::Spoke => 'Spoke, no change',
            self::CallBack => 'Asked to call back',
            self::NotReachable => 'Not reachable',
            self::NotInterested => 'Not interested',
            self::WrongNumber => 'Wrong number',
        };
    }

    /** Outcomes that usually need another follow-up. */
    public function needsAnother(): bool
    {
        return in_array($this, [self::Interested, self::Spoke, self::CallBack, self::NotReachable], true);
    }
}
