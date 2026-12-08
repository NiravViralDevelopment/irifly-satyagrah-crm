<?php

namespace App\Enums;

/** How money changed hands. */
enum PaymentMode: string
{
    use HasOptions;

    case Cash = 'cash';
    case Cheque = 'cheque';
    case Upi = 'upi';
    case BankTransfer = 'bank_transfer';
    case Card = 'card';
    case DemandDraft = 'demand_draft';
    case Loan = 'loan';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Cheque => 'Cheque',
            self::Upi => 'UPI',
            self::BankTransfer => 'Bank transfer',
            self::Card => 'Card',
            self::DemandDraft => 'Demand draft',
            self::Loan => 'Home loan',
        };
    }

    /** Cheques and transfers carry a number worth recording. */
    public function hasReference(): bool
    {
        return $this !== self::Cash;
    }
}
