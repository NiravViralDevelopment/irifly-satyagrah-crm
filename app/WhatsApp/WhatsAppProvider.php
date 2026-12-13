<?php

namespace App\WhatsApp;

use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;

/**
 * One WhatsApp Business provider. The demo provider is the first; Interakt,
 * Gupshup or Meta's own API is a new class implementing this, registered in
 * WhatsAppManager, with nothing else in the app changing.
 */
interface WhatsAppProvider
{
    /** Whether messages really leave the CRM. */
    public function isDemo(): bool;

    /**
     * Send the message and return the provider's id for it.
     *
     * @throws WhatsAppException
     */
    public function send(WhatsAppSetting $settings, WhatsAppMessage $message): string;
}
