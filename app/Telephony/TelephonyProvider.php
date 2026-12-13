<?php

namespace App\Telephony;

use App\Models\Call;
use App\Models\TelephonySetting;
use Illuminate\Http\Request;

/**
 * One cloud telephony provider. Exotel is the first; another provider is a new
 * class implementing this, registered in TelephonyManager.
 */
interface TelephonyProvider
{
    /**
     * Check that the account details work, without placing a call.
     *
     * @throws TelephonyException
     */
    public function verify(TelephonySetting $settings): void;

    /**
     * Ring the salesperson's phone, then connect them to the customer.
     * Returns the provider's id for the call.
     *
     * @throws TelephonyException
     */
    public function connect(TelephonySetting $settings, Call $call, string $statusCallbackUrl): string;

    /** Read a status update for a call we placed. Null when the request is not one we understand. */
    public function parseStatus(Request $request): ?CallEvent;

    /** Read an update about an incoming call. Null when the request is not one we understand. */
    public function parseIncoming(Request $request): ?CallEvent;

    /**
     * Download a recording and return its bytes.
     *
     * @throws TelephonyException
     */
    public function downloadRecording(TelephonySetting $settings, string $url): string;
}
