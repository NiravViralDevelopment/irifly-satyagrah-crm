<?php

namespace App\Enums;

/** Property types from the Irifly product plan. Shared with Property Management. */
enum PropertyType: string
{
    use HasOptions;

    case Flat = 'flat';
    case Villa = 'villa';
    case Bungalow = 'bungalow';
    case Penthouse = 'penthouse';
    case OfficeSpace = 'office_space';
    case Shop = 'shop';
    case Warehouse = 'warehouse';
    case Factory = 'factory';
    case ResidentialPlot = 'residential_plot';
    case CommercialPlot = 'commercial_plot';
    case Farmhouse = 'farmhouse';

    public function label(): string
    {
        return match ($this) {
            self::Flat => 'Flat / apartment',
            self::Villa => 'Villa',
            self::Bungalow => 'Bungalow',
            self::Penthouse => 'Penthouse',
            self::OfficeSpace => 'Office space',
            self::Shop => 'Shop / showroom',
            self::Warehouse => 'Warehouse',
            self::Factory => 'Factory',
            self::ResidentialPlot => 'Residential plot',
            self::CommercialPlot => 'Commercial plot',
            self::Farmhouse => 'Farmhouse',
        };
    }

    /** Types where bedrooms (BHK) mean something. */
    public function hasBedrooms(): bool
    {
        return in_array($this, [self::Flat, self::Villa, self::Bungalow, self::Penthouse, self::Farmhouse], true);
    }
}
