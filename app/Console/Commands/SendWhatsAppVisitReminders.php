<?php

namespace App\Console\Commands;

use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\GroupStatus;
use App\Enums\Module;
use App\Enums\SiteVisitStatus;
use App\Enums\WhatsAppTrigger;
use App\Models\Company;
use App\Models\SiteVisit;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Runs every evening (routes/console.php): reminds each customer on WhatsApp
 * of their site visit tomorrow. A visit gets one reminder a day, so running it
 * twice sends nothing new.
 */
class SendWhatsAppVisitReminders extends Command
{
    /** @var string */
    protected $signature = 'irifly:whatsapp-visit-reminders';

    /** @var string */
    protected $description = "Remind customers on WhatsApp of tomorrow's site visits";

    public function handle(WhatsAppService $whatsapp): int
    {
        $sent = 0;

        $companyIds = WhatsAppSetting::query()->withoutGlobalScopes()
            ->where('enabled', true)->where('visit_reminder', true)->pluck('company_id');

        Company::query()->whereIn('id', $companyIds)->where('status', GroupStatus::Active->value)->with('plan')->get()
            ->each(function (Company $company) use ($whatsapp, &$sent): void {
                if (! $company->subscription()->allowsAccess() || ! $company->hasModule(Module::WhatsApp) || ! $company->hasModule(Module::SiteVisits)) {
                    return;
                }

                $tomorrow = CarbonImmutable::now($company->timezone ?: 'Asia/Kolkata')->addDay();

                SiteVisit::query()->withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('status', SiteVisitStatus::Scheduled->value)
                    ->whereBetween('scheduled_at', [$tomorrow->startOfDay()->utc(), $tomorrow->endOfDay()->utc()])
                    ->get()
                    ->each(function (SiteVisit $visit) use ($whatsapp, &$sent): void {
                        $already = WhatsAppMessage::query()->withoutGlobalScopes()
                            ->where('trigger', WhatsAppTrigger::VisitReminder->value)
                            ->where('related_type', $visit->getMorphClass())
                            ->where('related_id', $visit->id)
                            ->where('created_at', '>=', now()->subHours(20))
                            ->exists();

                        if (! $already) {
                            $whatsapp->visitReminder($visit);
                            $sent++;
                        }
                    });
            });

        $this->info("Sent {$sent} visit ".($sent === 1 ? 'reminder' : 'reminders').'.');

        return self::SUCCESS;
    }
}
