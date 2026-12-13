<?php

namespace App\Telephony;

use InvalidArgumentException;

/** Picks the provider class for a group's telephony settings. */
final class TelephonyManager
{
    public const PROVIDERS = ['exotel' => 'Exotel'];

    public function provider(string $name): TelephonyProvider
    {
        return match ($name) {
            'exotel' => app(ExotelProvider::class),
            default => throw new InvalidArgumentException("Unknown telephony provider [{$name}]."),
        };
    }
}
