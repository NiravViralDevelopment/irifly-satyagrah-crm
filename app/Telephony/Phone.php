<?php

namespace App\Telephony;

use App\Support\IndianInput;

/** Phone numbers as the CRM stores them: +91 and ten digits. */
final class Phone
{
    /** "09820041123", "919820041123", "+91 98200 41123" -> "+919820041123". Null when it is not a usable number. */
    public static function e164(?string $value): ?string
    {
        $digits = IndianInput::mobileDigits($value);

        if ($digits === null || $digits === '') {
            return null;
        }

        if (strlen($digits) === 10) {
            return '+91'.$digits;
        }

        // Landlines and foreign numbers: keep what we were given, with a plus.
        return strlen($digits) >= 8 ? '+'.$digits : null;
    }
}
