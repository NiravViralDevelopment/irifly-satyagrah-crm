<?php

namespace App\Support;

use App\Models\Payment;

/**
 * UPI payment links (the same text a UPI QR code holds). Any UPI app (GPay,
 * PhonePe, Paytm, BHIM) opens it with the payee, amount and note filled in.
 */
final class Upi
{
    public static function configured(): bool
    {
        return preg_match('/^[\w.\-]{2,256}@[a-zA-Z][\w]{2,64}$/', Platform::get('upi_vpa')) === 1;
    }

    public static function link(Payment $payment): ?string
    {
        if (! self::configured()) {
            return null;
        }

        return 'upi://pay?'.http_build_query([
            'pa' => Platform::get('upi_vpa'),
            'pn' => Platform::get('upi_payee_name') ?: Platform::get('business_name'),
            'am' => number_format($payment->total / 100, 2, '.', ''),
            'cu' => 'INR',
            'tn' => mb_substr("Irifly {$payment->plan_name} {$payment->reference}", 0, 80),
            'tr' => $payment->reference,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
