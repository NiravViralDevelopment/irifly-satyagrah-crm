<?php

namespace App\Enums;

/** Pending until someone marks it done or cancels it. "Overdue" is a pending follow-up past its time. */
enum FollowUpStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Done => 'Done',
            self::Cancelled => 'Cancelled',
        };
    }
}
