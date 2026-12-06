<?php

namespace App\Enums;

enum ProjectStatus: string
{
    use HasOptions;

    case Planning = 'planning';
    case UnderConstruction = 'under_construction';
    case ReadyToMove = 'ready_to_move';
    case Completed = 'completed';
    case OnHold = 'on_hold';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'Planning',
            self::UnderConstruction => 'Under construction',
            self::ReadyToMove => 'Ready to move',
            self::Completed => 'Completed',
            self::OnHold => 'On hold',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Planning, self::OnHold => 'neutral',
            self::UnderConstruction => 'amber',
            self::ReadyToMove => 'tide',
            self::Completed => 'shoal',
        };
    }
}
