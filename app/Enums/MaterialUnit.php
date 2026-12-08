<?php

namespace App\Enums;

/** How a material is counted on site. */
enum MaterialUnit: string
{
    use HasOptions;

    case Nos = 'nos';
    case Bag = 'bag';
    case Kg = 'kg';
    case Ton = 'ton';
    case Quintal = 'quintal';
    case Cft = 'cft';
    case Cum = 'cum';
    case Brass = 'brass';
    case Sqft = 'sqft';
    case Rft = 'rft';
    case Litre = 'litre';
    case Roll = 'roll';
    case Bundle = 'bundle';

    public function label(): string
    {
        return match ($this) {
            self::Nos => 'Nos',
            self::Bag => 'Bags',
            self::Kg => 'Kg',
            self::Ton => 'Tonnes',
            self::Quintal => 'Quintals',
            self::Cft => 'Cft',
            self::Cum => 'Cu m',
            self::Brass => 'Brass',
            self::Sqft => 'Sq ft',
            self::Rft => 'Rft',
            self::Litre => 'Litres',
            self::Roll => 'Rolls',
            self::Bundle => 'Bundles',
        };
    }

    /** The short form shown beside a number: "250 bags". */
    /**
     * The unit as it reads after a rate or an average: "Rs 410 a bag", not
     * "a bags". Nos has no singular worth saying, so it reads "a unit".
     */
    public function one(): string
    {
        return match ($this) {
            self::Nos => 'unit',
            self::Bag => 'bag',
            self::Kg => 'kg',
            self::Ton => 't',
            self::Quintal => 'qtl',
            self::Cft => 'cft',
            self::Cum => 'cum',
            self::Brass => 'brass',
            self::Sqft => 'sqft',
            self::Rft => 'rft',
            self::Litre => 'L',
            self::Roll => 'roll',
            self::Bundle => 'bundle',
        };
    }

    public function short(): string
    {
        return match ($this) {
            self::Nos => 'nos',
            self::Bag => 'bags',
            self::Kg => 'kg',
            self::Ton => 't',
            self::Quintal => 'qtl',
            self::Cft => 'cft',
            self::Cum => 'cum',
            self::Brass => 'brass',
            self::Sqft => 'sqft',
            self::Rft => 'rft',
            self::Litre => 'L',
            self::Roll => 'rolls',
            self::Bundle => 'bundles',
        };
    }
}
