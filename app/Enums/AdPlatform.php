<?php

namespace App\Enums;

/** An ad platform whose lead forms and spend come into the CRM. */
enum AdPlatform: string
{
    use HasOptions;

    case GoogleAds = 'google_ads';
    case Meta = 'meta';

    public function label(): string
    {
        return match ($this) {
            self::GoogleAds => 'Google Ads',
            self::Meta => 'Facebook and Instagram',
        };
    }

    /** "a Google Ads lead form", for timelines. */
    public function formLabel(): string
    {
        return match ($this) {
            self::GoogleAds => 'a Google Ads lead form',
            self::Meta => 'a Facebook lead form',
        };
    }

    /** The lead source an ad lead gets when its campaign does not say. */
    public function defaultSource(): LeadSource
    {
        return match ($this) {
            self::GoogleAds => LeadSource::GoogleAds,
            self::Meta => LeadSource::Facebook,
        };
    }

    /** Whether real leads can come in today; the others work in demo groups only. */
    public function isLive(): bool
    {
        return $this === self::GoogleAds;
    }
}
