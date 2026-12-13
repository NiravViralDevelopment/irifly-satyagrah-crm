<?php

namespace App\Console\Commands;

use App\Ads\DemoAds;
use App\Enums\AdPlatform;
use App\Enums\Module;
use App\Models\AdConnection;
use App\Models\Company;
use Illuminate\Console\Command;

/**
 * Keeps the ad integrations of demo groups alive: now and then a sample lead
 * arrives from a running demo connection, and each night the day's sample
 * spend is added to the demo ad campaigns. Real groups are never touched.
 */
class RunDemoAds extends Command
{
    protected $signature = 'irifly:ads-demo
        {--spend : Add today\'s sample spend instead of leads}
        {--chance=30 : Per cent chance of a lead from each connection this run}';

    protected $description = 'Sample ad leads and spend for demo groups';

    public function handle(DemoAds $demo): int
    {
        $companies = Company::query()->where('is_demo', true)->get();

        foreach ($companies as $company) {
            if (! $company->subscription()->allowsAccess() || ! $company->hasModule(Module::Leads)) {
                continue;
            }

            if ($this->option('spend')) {
                $n = $demo->spend($company, now($company->timezone ?: 'Asia/Kolkata'));
                $n > 0 && $this->line("{$company->name}: spend added to {$n} campaigns");

                continue;
            }

            foreach (AdPlatform::cases() as $platform) {
                $connection = AdConnection::forCompany($company->id, $platform);

                if ($connection->runsDemo() && random_int(1, 100) <= (int) $this->option('chance')) {
                    $entry = $demo->lead($connection);
                    $this->line("{$company->name}: demo lead from {$platform->label()}, {$entry->name}");
                }
            }
        }

        return self::SUCCESS;
    }
}
