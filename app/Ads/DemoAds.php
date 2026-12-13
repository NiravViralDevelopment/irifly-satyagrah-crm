<?php

namespace App\Ads;

use App\Actions\Ads\RecordAdLead;
use App\Actions\Ads\RecordCampaignSpend;
use App\Enums\AdPlatform;
use App\Models\AdConnection;
use App\Models\AdLead;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Sample ad leads and daily spend for demo groups, so the ad integrations can
 * be shown before a group connects its real accounts. Everything made here is
 * marked as demo, and only connections in a demo group run it.
 */
final class DemoAds
{
    private const FIRST = ['Hiren', 'Jignesh', 'Krupa', 'Dhruv', 'Nidhi', 'Parth', 'Bhavik', 'Hetal', 'Chirag', 'Riddhi',
        'Mehul', 'Foram', 'Ketan', 'Darshana', 'Yash', 'Pinal', 'Tejas', 'Komal', 'Sagar', 'Khushbu', 'Nirali', 'Harsh', 'Vishal', 'Ami'];

    private const LAST = ['Patel', 'Shah', 'Desai', 'Mehta', 'Joshi', 'Parikh', 'Trivedi', 'Bhatt', 'Panchal', 'Modi', 'Thakkar', 'Vyas', 'Chauhan', 'Rana', 'Soni'];

    private const CITIES = ['Ahmedabad', 'Gandhinagar', 'Vadodara', 'Surat', 'Rajkot', 'Anand'];

    private const QUESTIONS = [
        'Which home are you looking for?' => ['2 BHK', '3 BHK', '4 BHK', 'Plot', 'Shop or office'],
        'Your budget' => ['40 to 60 lakh', '60 to 90 lakh', '90 lakh to 1.2 crore', 'Above 1.2 crore'],
        'When do you plan to buy?' => ['Within a month', 'In 1 to 3 months', 'In 3 to 6 months', 'Just exploring'],
    ];

    /** Spend a day in rupees, lowest and highest, by platform. */
    private const DAILY_SPEND = ['google_ads' => [900, 3200], 'meta' => [600, 2600]];

    public function __construct(private RecordAdLead $record, private RecordCampaignSpend $spend) {}

    /** One sample lead form from the platform, on one of its campaigns. Backdated when a time is given. */
    public function lead(AdConnection $connection, ?CarbonInterface $at = null): AdLead
    {
        $campaign = Campaign::query()->withoutGlobalScopes()
            ->where('company_id', $connection->company_id)
            ->where('ad_platform', $connection->platform->value)
            ->where('is_active', true)
            ->whereNotNull('ad_campaign_id')
            ->inRandomOrder()
            ->first();

        $first = self::FIRST[array_rand(self::FIRST)];
        $last = self::LAST[array_rand(self::LAST)];
        $answers = [];

        foreach (self::QUESTIONS as $question => $choices) {
            $answers[$question] = $choices[array_rand($choices)];
        }

        $entry = $this->record->handle($connection, [
            'external_id' => 'demo-'.Str::lower(Str::random(24)),
            'name' => "{$first} {$last}",
            'mobile' => $this->freeMobile($connection->company_id),
            'email' => random_int(0, 1) === 1 ? Str::lower("{$first}.{$last}").random_int(10, 99).'@example.com' : null,
            'city' => self::CITIES[array_rand(self::CITIES)],
            'ad_campaign_id' => $campaign?->ad_campaign_id,
            'form_name' => $connection->platform === AdPlatform::GoogleAds ? 'Enquiry form, search ads' : 'Instant form, new homes',
            'answers' => $answers,
            'demo' => true,
        ]);

        if ($at !== null) {
            // Stored as UTC, like every time in the database.
            $at = CarbonImmutable::instance($at)->utc();
            $entry->forceFill(['received_at' => $at, 'created_at' => $at, 'updated_at' => $at])->save();

            if ($entry->lead_id !== null && $entry->outcome === AdLead::CREATED) {
                Lead::query()->withoutGlobalScopes()->whereKey($entry->lead_id)->update(['created_at' => $at, 'updated_at' => $at]);
                LeadActivity::query()->withoutGlobalScopes()->where('lead_id', $entry->lead_id)->update(['created_at' => $at]);
            }
        }

        return $entry;
    }

    /** A day's sample spend on each running ad campaign of a demo group. Returns how many campaigns got spend. */
    public function spend(Company $company, CarbonInterface $day): int
    {
        $running = array_values(array_filter(
            AdPlatform::cases(),
            fn (AdPlatform $p): bool => AdConnection::forCompany($company->id, $p)->runsDemo(),
        ));

        if ($running === []) {
            return 0;
        }

        $date = CarbonImmutable::parse($day->toDateString());
        $campaigns = Campaign::query()->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereIn('ad_platform', array_map(fn (AdPlatform $p): string => $p->value, $running))
            ->where(fn ($q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $date->toDateString()))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()))
            ->get();

        foreach ($campaigns as $campaign) {
            $platform = $campaign->ad_platform ?? AdPlatform::Meta;
            [$low, $high] = self::DAILY_SPEND[$platform->value];
            $this->spend->handle($campaign, $date, random_int($low, $high) * 100, $platform->value, true);
        }

        return $campaigns->count();
    }

    /** A made-up mobile number that is not a lead in the group yet. */
    private function freeMobile(int $companyId): string
    {
        do {
            $mobile = '+919'.random_int(100000000, 999999999);
        } while (Lead::query()->withoutGlobalScopes()->where('company_id', $companyId)->where('mobile', $mobile)->exists());

        return $mobile;
    }
}
