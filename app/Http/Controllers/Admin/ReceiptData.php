<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Presenters\PlatformPresenter;
use App\Models\Payment;
use App\Support\Platform;

/** Props for a payment receipt, shown to the super admin and to the group. */
final class ReceiptData
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Payment $payment): array
    {
        abort_unless($payment->status === PaymentStatus::Verified, 404);
        $payment->loadMissing(['company', 'verifier', 'requester']);

        return [
            'payment' => PlatformPresenter::payment($payment),
            'seller' => [
                'name' => Platform::get('business_name'),
                'address' => Platform::get('business_address'),
                'gstin' => Platform::get('business_gstin'),
                'email' => Platform::get('support_email'),
                'phone' => Platform::get('support_phone'),
            ],
            'buyer' => [
                'name' => $payment->company->name,
                'address' => $payment->company->address,
                'gstin' => $payment->company->gstin,
                'email' => $payment->company->email,
            ],
        ];
    }
}
