<?php

namespace App\Enums;

/** Managers' expenses are approved as they are recorded; sales agents' wait for a manager. */
enum ExpenseStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for approval',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Approved => 'tide',
            self::Rejected => 'coral',
        };
    }
}
