<?php

namespace App\Enums;

/** Roughly what a material is for, so spend can be grouped. */
enum MaterialCategory: string
{
    use HasOptions;

    case Cement = 'cement';
    case Steel = 'steel';
    case Aggregate = 'aggregate';
    case Bricks = 'bricks';
    case Timber = 'timber';
    case Electrical = 'electrical';
    case Plumbing = 'plumbing';
    case Finishing = 'finishing';
    case Hardware = 'hardware';
    case Safety = 'safety';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cement => 'Cement',
            self::Steel => 'Steel',
            self::Aggregate => 'Sand and aggregate',
            self::Bricks => 'Bricks and blocks',
            self::Timber => 'Timber and ply',
            self::Electrical => 'Electrical',
            self::Plumbing => 'Plumbing',
            self::Finishing => 'Finishing',
            self::Hardware => 'Hardware',
            self::Safety => 'Safety',
            self::Other => 'Other',
        };
    }
}
