<?php

namespace App\Enums;

/**
 * Shared helpers for enums shown in the interface as options.
 */
trait HasOptions
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }

    /**
     * Match a value or a label, case-insensitively ("Site visit", "site_visit").
     */
    public static function fromLoose(?string $input): ?self
    {
        $needle = strtolower(trim((string) $input));

        if ($needle === '') {
            return null;
        }

        foreach (self::cases() as $case) {
            if ($needle === $case->value || $needle === strtolower($case->label())) {
                return $case;
            }
        }

        return self::tryFrom(str_replace([' ', '-', '/'], '_', $needle));
    }
}
