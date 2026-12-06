<?php

namespace App\Enums;

enum PaymentMethod: string
{
    use HasOptions;

    case UpiQr = 'upi_qr';
    case Upi = 'upi';
    case BankTransfer = 'bank_transfer';
    case Cheque = 'cheque';
    case Cash = 'cash';
    case Card = 'card';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::UpiQr => 'UPI (QR on subscription page)',
            self::Upi => 'UPI',
            self::BankTransfer => 'Bank transfer (NEFT, RTGS, IMPS)',
            self::Cheque => 'Cheque',
            self::Cash => 'Cash',
            self::Card => 'Card',
            self::Other => 'Other',
        };
    }
}
