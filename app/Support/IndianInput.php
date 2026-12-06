<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Throwable;

/**
 * Normalises what people type in Indian forms and spreadsheets.
 */
final class IndianInput
{
    /** "+91 98200-41123", "09820041123", "919820041123" -> "9820041123". Other input is returned as digits. */
    public static function mobileDigits(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return $digits;
    }

    /** "2,50,000" or "₹2,50,000.00" -> 250000 (whole rupees). Empty -> null. */
    public static function rupees(mixed $value): int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        $clean = preg_replace('/[^\d.]/', '', (string) $value) ?? '';

        if ($clean === '' || ! preg_match('/^\d+(\.\d{1,2})?$/', $clean)) {
            return (string) $value; // let validation report it
        }

        return (int) floor((float) $clean);
    }

    /**
     * A date or date-time typed in the company's time zone, returned as an
     * ISO 8601 string in UTC. Accepts "2026-12-06T11:00" (browser),
     * "06/12/2026 11:00", "06/12/2026" and "2026-12-06". Unreadable input
     * is returned unchanged so validation can report it.
     */
    public static function localDateTime(string $value, string $timezone): string
    {
        $value = trim($value);

        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'd/m/Y H:i', 'd-m-Y H:i', 'Y-m-d H:i', 'Y-m-d H:i:s', 'd/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value, $timezone);
            } catch (Throwable) {
                continue;
            }

            if ($date !== null && $date->format($format) === $value) {
                if (! str_contains($format, 'H')) {
                    $date->setTime(10, 0);
                }

                return $date->utc()->toIso8601String();
            }
        }

        return $value;
    }
}
