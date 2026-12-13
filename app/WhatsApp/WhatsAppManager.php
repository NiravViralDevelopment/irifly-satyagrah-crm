<?php

namespace App\WhatsApp;

use InvalidArgumentException;

/** Picks the provider class for a group's WhatsApp settings. */
final class WhatsAppManager
{
    /**
     * Every provider the settings page lists. Only the ones marked available
     * can be chosen; the others are shown so a group knows what is coming.
     *
     * @var array<string, array{label: string, available: bool}>
     */
    public const PROVIDERS = [
        'demo' => ['label' => 'Demo (messages are recorded, not sent)', 'available' => true],
        'interakt' => ['label' => 'Interakt', 'available' => false],
        'gupshup' => ['label' => 'Gupshup', 'available' => false],
        'meta' => ['label' => 'WhatsApp Cloud API (Meta)', 'available' => false],
    ];

    public function provider(string $name): WhatsAppProvider
    {
        return match ($name) {
            'demo' => app(DemoWhatsAppProvider::class),
            default => throw new InvalidArgumentException("The WhatsApp provider [{$name}] is not connected yet."),
        };
    }
}
