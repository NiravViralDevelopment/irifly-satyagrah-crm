<?php

namespace App\Enums;

/** The main relationship a customer has with the business. */
enum CustomerType: string
{
    use HasOptions;

    case Buyer = 'buyer';
    case Seller = 'seller';
    case Investor = 'investor';
    case Tenant = 'tenant';
    case Landlord = 'landlord';

    public function label(): string
    {
        return match ($this) {
            self::Buyer => 'Buyer',
            self::Seller => 'Seller',
            self::Investor => 'Investor',
            self::Tenant => 'Tenant',
            self::Landlord => 'Landlord',
        };
    }

    /** Plural for tabs: "Buyers". */
    public function plural(): string
    {
        return $this->label().'s';
    }

    /** What a new requirement for this kind of customer usually is. */
    public function defaultIntent(): RequirementIntent
    {
        return match ($this) {
            self::Buyer, self::Investor => RequirementIntent::Buy,
            self::Seller => RequirementIntent::Sell,
            self::Tenant => RequirementIntent::Rent,
            self::Landlord => RequirementIntent::RentOut,
        };
    }
}
