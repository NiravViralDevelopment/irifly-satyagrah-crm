<?php

namespace Database\Seeders\Demo;

use App\Ads\DemoAds;
use App\Enums\AdPlatform;
use App\Enums\LeadSource;
use App\Enums\Module;
use App\Models\AdConnection;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * A month of ads for a demo group: Facebook, Instagram and Google Ads
 * campaigns linked to their platforms, their daily spend, and about two
 * dozen leads from their lead forms, all marked as demo. The demo
 * connections stay on, so new sample leads keep arriving.
 */
final class DemoAdsSeeder
{
    private const CAMPAIGNS = [
        ['Navratri offer, Facebook', LeadSource::Facebook, AdPlatform::Meta, '120210443500001'],
        ['3 BHK reels, Instagram', LeadSource::Instagram, AdPlatform::Meta, '120210443500002'],
        ['New homes search, Google', LeadSource::GoogleAds, AdPlatform::GoogleAds, '21034567890'],
    ];

    public function __construct(private DemoAds $demo) {}

    /** Returns how many ad leads were added. */
    public function run(Company $company, User $owner): int
    {
        if (! $company->hasModule(Module::Leads)
            || Campaign::query()->where('company_id', $company->id)->whereNotNull('ad_platform')->exists()) {
            return 0;
        }

        $tz = $company->timezone ?: 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->startOfDay();
        $project = Project::query()->where('company_id', $company->id)->orderBy('id')->first();

        foreach (self::CAMPAIGNS as [$name, $source, $platform, $adId]) {
            $campaign = new Campaign([
                'name' => $name,
                'source' => $source,
                'ad_platform' => $platform,
                'ad_campaign_id' => $adId,
                'project_id' => $project?->id,
                'starts_on' => $today->subDays(30)->toDateString(),
                'is_active' => true,
                'spend' => 0,
            ]);
            $campaign->company_id = $company->id;
            $campaign->code = Campaign::codeFor($name, $company->id);
            $campaign->created_by = $owner->id;
            $campaign->save();
        }

        foreach (AdPlatform::cases() as $platform) {
            $c = AdConnection::forCompany($company->id, $platform);
            $c->forceFill([
                'enabled' => true,
                'demo' => true,
                'webhook_key' => $platform === AdPlatform::GoogleAds ? ($c->webhook_key ?? AdConnection::newKey()) : null,
            ])->save();
        }

        for ($d = 30; $d >= 1; $d--) {
            $this->demo->spend($company, $today->subDays($d));
        }

        $added = 0;
        foreach (AdPlatform::cases() as $platform) {
            $connection = AdConnection::forCompany($company->id, $platform);
            $count = $platform === AdPlatform::Meta ? 16 : 8;

            for ($i = 0; $i < $count; $i++) {
                $at = $today->subDays(random_int(0, 29))->setTime(random_int(9, 21), random_int(0, 59));
                if ($at->isFuture()) {
                    $at = CarbonImmutable::now($tz)->subMinutes(random_int(5, 90));
                }
                $this->demo->lead($connection, $at);
                $added++;
            }
        }

        return $added;
    }
}
