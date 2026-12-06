<?php

namespace App\Enums;

enum TaskStatus: string
{
    use HasOptions;

    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'To do',
            self::InProgress => 'In progress',
            self::Done => 'Done',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Todo => 'neutral',
            self::InProgress => 'tide',
            self::Done => 'shoal',
        };
    }
}
