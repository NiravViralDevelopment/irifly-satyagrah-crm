<?php

namespace App\Enums;

/** What kind of paper a document is. */
enum DocumentCategory: string
{
    use HasOptions;

    case Agreement = 'agreement';
    case Identity = 'identity';
    case Address = 'address';
    case Payment = 'payment';
    case Loan = 'loan';
    case PropertyPaper = 'property_paper';
    case Approval = 'approval';
    case Plan = 'plan';
    case Photo = 'photo';
    case Brochure = 'brochure';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Agreement => 'Agreement or contract',
            self::Identity => 'Identity proof (PAN, Aadhaar)',
            self::Address => 'Address proof',
            self::Payment => 'Payment proof or receipt',
            self::Loan => 'Home loan papers',
            self::PropertyPaper => 'Title and property papers',
            self::Approval => 'Approval or licence (RERA, NOC)',
            self::Plan => 'Plan or drawing',
            self::Photo => 'Photo',
            self::Brochure => 'Brochure, shared on price lists',
            self::Other => 'Other',
        };
    }

    /** Short form for lists and badges. */
    public function short(): string
    {
        return match ($this) {
            self::Agreement => 'Agreement',
            self::Identity => 'Identity',
            self::Address => 'Address proof',
            self::Payment => 'Payment',
            self::Loan => 'Home loan',
            self::PropertyPaper => 'Property papers',
            self::Approval => 'Approval',
            self::Plan => 'Plan',
            self::Photo => 'Photo',
            self::Brochure => 'Brochure',
            self::Other => 'Other',
        };
    }
}
