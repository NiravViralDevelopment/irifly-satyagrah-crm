<?php

namespace App\Jobs\WhatsApp;

use App\Enums\WhatsAppStatus;
use App\Models\WhatsAppMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Demo messages only: marks the message delivered, then read a minute or two
 * later, so the ticks in a demo behave as they would with a real account.
 */
class SimulateDemoReceipts implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $messageId, public bool $read = false) {}

    public function handle(): void
    {
        $message = WhatsAppMessage::query()->withoutGlobalScopes()->find($this->messageId);

        if ($message === null || ! $message->is_demo || $message->status === WhatsAppStatus::Failed) {
            return;
        }

        if (! $this->read) {
            $message->advance(WhatsAppStatus::Delivered);
            self::dispatch($message->id, true)->delay(now()->addSeconds(random_int(60, 150)));

            return;
        }

        $message->advance(WhatsAppStatus::Read);
    }
}
