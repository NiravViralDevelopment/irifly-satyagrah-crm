<?php

namespace App\Enums;

enum ProjectType: string
{
    use HasOptions;

    case Residential = 'residential';
    case Commercial = 'commercial';
    case Mixed = 'mixed';
    case Plotted = 'plotted';
    case Villas = 'villas';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Residential => 'Residential',
            self::Commercial => 'Commercial',
            self::Mixed => 'Mixed use',
            self::Plotted => 'Plotted development',
            self::Villas => 'Villas and bungalows',
            self::Other => 'Other',
        };
    }
}
