<?php

namespace App\Enums;

enum LeadSource: string
{
    use HasOptions;

    case Website = 'website';
    case Facebook = 'facebook';
    case Instagram = 'instagram';
    case GoogleAds = 'google_ads';
    case Referral = 'referral';
    case PropertyPortal = 'property_portal';
    case WalkIn = 'walk_in';
    case PhoneCall = 'phone_call';
    case WhatsApp = 'whatsapp';
    case Email = 'email';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::Facebook => 'Facebook',
            self::Instagram => 'Instagram',
            self::GoogleAds => 'Google Ads',
            self::Referral => 'Referral',
            self::PropertyPortal => 'Property portal',
            self::WalkIn => 'Walk-in',
            self::PhoneCall => 'Phone call',
            self::WhatsApp => 'WhatsApp',
            self::Email => 'Email',
            self::Other => 'Other',
        };
    }
}
