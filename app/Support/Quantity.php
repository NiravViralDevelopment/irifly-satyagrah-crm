<?php

namespace App\Support;

/**
 * Quantities on site are kept as whole thousandths of a unit, the way money is
 * kept as whole paise: 12.5 bags is 12500. Three decimals is enough for every
 * unit a site uses and keeps the arithmetic exact.
 */
final class Quantity
{
    public const SCALE = 1000;

    /** The most a single entry may be: a million units. */
    public const MAX = 1_000_000 * self::SCALE;

    /**
     * "12.5", "1,250" or 12.5 -> 12500. Empty -> null. Anything unreadable is
     * returned unchanged so validation can report it.
     */
    public static function parse(mixed $value): int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value * self::SCALE;
        }

        $clean = preg_replace('/[^\d.\-]/', '', (string) $value) ?? '';

        if ($clean === '' || ! preg_match('/^-?\d+(\.\d{1,3})?$/', $clean)) {
            return (string) $value;
        }

        // Round rather than truncate, so 0.3335 does not quietly lose a gram.
        return (int) round((float) $clean * self::SCALE);
    }

    /** 12500 -> "12.5", 250000 -> "250". Trailing zeros are dropped. */
    public static function format(int $thousandths): string
    {
        $text = number_format($thousandths / self::SCALE, 3, '.', '');

        return rtrim(rtrim($text, '0'), '.') ?: '0';
    }
}
