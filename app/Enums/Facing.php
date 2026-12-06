<?php

namespace App\Enums;

enum Facing: string
{
    use HasOptions;

    case North = 'north';
    case NorthEast = 'north_east';
    case East = 'east';
    case SouthEast = 'south_east';
    case South = 'south';
    case SouthWest = 'south_west';
    case West = 'west';
    case NorthWest = 'north_west';

    public function label(): string
    {
        return match ($this) {
            self::North => 'North',
            self::NorthEast => 'North-east',
            self::East => 'East',
            self::SouthEast => 'South-east',
            self::South => 'South',
            self::SouthWest => 'South-west',
            self::West => 'West',
            self::NorthWest => 'North-west',
        };
    }
}
