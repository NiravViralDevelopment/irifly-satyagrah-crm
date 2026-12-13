<?php

namespace App\WhatsApp;

use App\Jobs\WhatsApp\SimulateDemoReceipts;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use Illuminate\Support\Str;

/**
 * For demo groups: records the message without sending it, then marks it
 * delivered and read a little later, as a real account would report.
 */
final class DemoWhatsAppProvider implements WhatsAppProvider
{
    public function isDemo(): bool
    {
        return true;
    }

    public function send(WhatsAppSetting $settings, WhatsAppMessage $message): string
    {
        SimulateDemoReceipts::dispatch($message->id)->delay(now()->addSeconds(20));

        return 'demo-'.Str::lower(Str::random(16));
    }
}
