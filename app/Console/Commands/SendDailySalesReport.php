<?php

namespace App\Console\Commands;

use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\GroupStatus;
use App\Enums\Module;
use App\Enums\WhatsAppTrigger;
use App\Models\Company;
use App\Models\User;
use App\Models\WhatsAppSetting;
use App\Notifications\DailySalesReport;
use App\Reports\DailySalesSummary;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Runs every evening (routes/console.php): emails each group's owners,
 * admins and managers the day's numbers, and sends them on WhatsApp too when
 * the group has that switched on and the manager has a mobile on their profile. Groups that switched it off in
 * Settings, and days with nothing to report, send nothing.
 */
class SendDailySalesReport extends Command
{
    /** @var string */
    protected $signature = 'irifly:daily-sales-report {--date= : The day to report, Y-m-d in each group\'s time zone; today if left out}';

    /** @var string */
    protected $description = 'Email managers the day\'s leads, site visits, bookings and money received';

    public function handle(WhatsAppService $whatsapp): int
    {
        $sent = 0;
        $date = $this->option('date');

        Company::query()
            ->where('status', GroupStatus::Active->value)
            ->where('daily_sales_report', true)
            ->with('plan')
            ->chunkById(100, function ($companies) use (&$sent, $date, $whatsapp): void {
                foreach ($companies as $company) {
                    if (! $company->subscription()->allowsAccess() || ! $company->hasModule(Module::Leads)) {
                        continue;
                    }

                    $tz = $company->timezone ?: 'Asia/Kolkata';
                    $day = is_string($date) && $date !== '' ? CarbonImmutable::parse($date, $tz) : CarbonImmutable::now($tz);
                    $numbers = DailySalesSummary::for($company, $day);

                    if (DailySalesSummary::isQuiet($numbers)) {
                        continue;
                    }

                    $onWhatsApp = WhatsAppSetting::forCompany($company->id)->sends(WhatsAppTrigger::DailyReport);

                    User::query()->where('company_id', $company->id)->where('is_active', true)->get()
                        ->filter(fn (User $u): bool => $u->canManageLeads())
                        ->each(function (User $u) use ($company, $numbers, $onWhatsApp, $whatsapp, &$sent): void {
                            $u->notify(new DailySalesReport($company->name, $numbers));
                            $sent++;

                            if ($onWhatsApp && $u->phone !== null) {
                                $whatsapp->automatic(WhatsAppTrigger::DailyReport, $u, null, ['report' => WhatsAppService::reportText($numbers)]);
                            }
                        });
                }
            });

        $this->info("Sent {$sent} evening ".($sent === 1 ? 'report' : 'reports').'.');

        return self::SUCCESS;
    }
}
