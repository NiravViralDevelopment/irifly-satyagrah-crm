<?php

namespace App\Enums;

enum PropertyCategory: string
{
    use HasOptions;

    case Residential = 'residential';
    case Commercial = 'commercial';
    case Industrial = 'industrial';
    case AgriculturalLand = 'agricultural_land';
    case PlotLand = 'plot_land';
    case Rental = 'rental';
    case Luxury = 'luxury';

    public function label(): string
    {
        return match ($this) {
            self::Residential => 'Residential',
            self::Commercial => 'Commercial',
            self::Industrial => 'Industrial',
            self::AgriculturalLand => 'Agricultural land',
            self::PlotLand => 'Plot / land',
            self::Rental => 'Rental property',
            self::Luxury => 'Luxury property',
        };
    }
}
