<?php

namespace App\Http\Controllers\Telephony;

use App\Actions\Telephony\CallService;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\TelephonySetting;
use App\Telephony\Phone;
use App\Telephony\TelephonyManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Where the provider tells us about calls. There is no signed-in user: the
 * secret token in the URL says which group the call belongs to, so a wrong
 * token, or a group whose plan no longer includes telephony, gets "not found".
 * The answer is a plain 200, which Exotel's Passthru applet needs to carry on
 * with the call flow.
 */
class TelephonyWebhookController extends Controller
{
    public function status(Request $request, string $token, TelephonyManager $telephony, CallService $calls): Response
    {
        $settings = $this->settings($token);
        $event = $telephony->provider($settings->provider)->parseStatus($request);

        if ($event !== null) {
            $calls->applyStatus($settings, $event);
        }

        return response('OK', 200, ['Content-Type' => 'text/plain']);
    }

    public function incoming(Request $request, string $token, TelephonyManager $telephony, CallService $calls): Response
    {
        $settings = $this->settings($token);
        $event = $telephony->provider($settings->provider)->parseIncoming($request);

        if ($event !== null) {
            $calls->applyIncoming($settings, $event);
        }

        return response('OK', 200, ['Content-Type' => 'text/plain']);
    }

    /**
     * Exotel's Connect applet, set to "Dial whom: from URL", asks here whom an
     * incoming call should ring: the caller's own salesperson first, then
     * backups. Whoever answers hears which campaign the call came from.
     * Exotel waits 5 seconds at most, so this only reads.
     */
    public function route(Request $request, string $token, CallService $calls): JsonResponse
    {
        $settings = $this->settings($token);
        $caller = Phone::e164($request->string('CallFrom')->toString() ?: $request->string('From')->toString());
        $line = Phone::e164($request->string('CallTo')->toString() ?: $request->string('To')->toString());
        $sid = $request->string('CallSid')->toString();

        $route = $calls->routeIncoming($settings, $sid !== '' ? $sid : null, $caller, $line);

        $whisper = match (true) {
            $route['campaign'] !== null => "Call from the {$route['campaign']->name} campaign.",
            $route['subject'] instanceof Customer => "Call from your customer {$route['subject']->name}.",
            $route['subject'] !== null && ! str_starts_with($route['subject']->name, 'Caller ') => "Call from {$route['subject']->name}.",
            default => null,
        };

        return response()->json(array_filter([
            'fetch_after_attempt' => false,
            'destination' => ['numbers' => $route['numbers']],
            'record' => $settings->record_calls,
            'max_ringing_duration' => 25,
            'max_conversation_duration' => 3600,
            // Spoken to the salesperson only, before the caller is put through.
            'start_call_playback' => $whisper !== null ? ['playback_to' => 'callee', 'type' => 'text', 'value' => $whisper] : null,
        ], fn ($v): bool => $v !== null));
    }

    private function settings(string $token): TelephonySetting
    {
        $settings = TelephonySetting::query()->withoutGlobalScopes()->with('company.plan')->where('webhook_token', $token)->first();

        abort_if($settings === null || ! $settings->enabled || ! $settings->company?->hasModule(Module::Telephony), 404);

        return $settings;
    }
}
