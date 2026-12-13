<?php

namespace App\Telephony;

use App\Enums\CallDirection;
use App\Enums\CallStatus;
use App\Models\Call;
use App\Models\TelephonySetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Exotel (exotel.com), through its Voice v1 API.
 *
 * Outgoing calls use "Connect two numbers": Exotel rings the salesperson first,
 * then the customer, from the group's ExoPhone, and posts the result to our
 * status callback. Incoming calls reach us through a Passthru applet placed in
 * the ExoPhone's call flow, before and after its Connect applet.
 *
 * Exotel reports times in the account's time zone, which for Indian accounts
 * is India time.
 */
final class ExotelProvider implements TelephonyProvider
{
    private const TIMEZONE = 'Asia/Kolkata';

    /** Longest call we allow, in seconds (Exotel's own ceiling is 4 hours). */
    private const TIME_LIMIT = 3600;

    /** Seconds to ring each side before giving up. */
    private const RING_TIMEOUT = 30;

    public function verify(TelephonySetting $settings): void
    {
        $url = sprintf('https://%s/v1/Accounts/%s.json', $settings->subdomain, rawurlencode((string) $settings->account_sid));

        try {
            $response = Http::withBasicAuth((string) $settings->api_key, (string) $settings->api_token)->acceptJson()->timeout(15)->get($url);
        } catch (ConnectionException) {
            throw new TelephonyException('Exotel could not be reached. Check the region and try again.');
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new TelephonyException('Exotel did not accept the API key and token.');
        }

        if (! $response->successful()) {
            throw new TelephonyException("Exotel could not find that account (HTTP {$response->status()}). Check the account SID and region.");
        }
    }

    public function connect(TelephonySetting $settings, Call $call, string $statusCallbackUrl): string
    {
        $url = sprintf('https://%s/v1/Accounts/%s/Calls/connect.json', $settings->subdomain, rawurlencode((string) $settings->account_sid));

        try {
            $response = Http::withBasicAuth((string) $settings->api_key, (string) $settings->api_token)
                ->asForm()
                ->acceptJson()
                ->timeout(20)
                ->post($url, [
                    'From' => $call->agent_number,
                    'To' => $call->customer_number,
                    'CallerId' => $settings->caller_id,
                    'CallType' => 'trans',
                    'Record' => $settings->record_calls ? 'true' : 'false',
                    'TimeLimit' => self::TIME_LIMIT,
                    'TimeOut' => self::RING_TIMEOUT,
                    'StatusCallback' => $statusCallbackUrl,
                    'StatusCallbackEvents[0]' => 'terminal',
                    'StatusCallbackContentType' => 'application/json',
                    'CustomField' => (string) $call->id,
                ]);
        } catch (ConnectionException) {
            throw new TelephonyException('Exotel could not be reached. Try again in a minute.');
        }

        if ($response->status() === 401) {
            throw new TelephonyException('Exotel did not accept the account details. Check them in Settings, Telephony.');
        }

        $sid = $response->json('Call.Sid');

        if (! $response->successful() || ! is_string($sid) || $sid === '') {
            Log::warning('Exotel refused a call.', ['call' => $call->id, 'status' => $response->status(), 'body' => mb_substr($response->body(), 0, 1000)]);

            // A 403 with valid credentials is a rule on the account (KYC, a trial's
            // verified-numbers list, DND), and Exotel's own message says which.
            $reason = $response->json('RestException.Message');
            $reason = is_string($reason) && $reason !== '' ? $reason : null;

            throw new TelephonyException(match (true) {
                $reason !== null => "Exotel could not place the call: {$reason}",
                $response->status() === 403 => 'Exotel refused the call. On a trial account, both numbers must be verified in Exotel, and some calls need KYC.',
                default => 'Exotel could not place the call.',
            });
        }

        return $sid;
    }

    public function parseStatus(Request $request): ?CallEvent
    {
        $sid = $this->string($request, 'CallSid');

        if ($sid === null) {
            return null;
        }

        $talk = $this->int($request, 'ConversationDuration');
        $status = match (strtolower((string) $this->string($request, 'Status'))) {
            'completed' => ($talk ?? 0) > 0 ? CallStatus::Completed : CallStatus::NoAnswer,
            'in-progress' => CallStatus::InProgress,
            'queued', 'ringing' => CallStatus::Queued,
            'busy' => CallStatus::Busy,
            'no-answer', 'canceled', 'cancelled' => CallStatus::NoAnswer,
            default => CallStatus::Failed,
        };

        if (strtolower((string) $this->string($request, 'EventType')) === 'answered' && ! $status->isFinal()) {
            $status = CallStatus::InProgress;
        }

        $customField = $this->string($request, 'CustomField');

        return new CallEvent(
            providerCallId: $sid,
            direction: CallDirection::Outbound,
            status: $status,
            customerNumber: Phone::e164($this->string($request, 'To')),
            agentNumber: Phone::e164($this->string($request, 'From')),
            startedAt: $this->time($request, 'StartTime'),
            endedAt: $this->time($request, 'EndTime'),
            durationSeconds: $this->int($request, 'Duration'),
            talkSeconds: $talk,
            recordingUrl: $this->string($request, 'RecordingUrl'),
            callId: $customField !== null && ctype_digit($customField) ? (int) $customField : null,
        );
    }

    public function parseIncoming(Request $request): ?CallEvent
    {
        $sid = $this->string($request, 'CallSid');
        $from = Phone::e164($this->string($request, 'CallFrom') ?? $this->string($request, 'From'));

        if ($sid === null || $from === null) {
            return null;
        }

        $dialStatus = $this->string($request, 'DialCallStatus');
        $talk = $this->int($request, 'DialCallDuration');

        $status = match (true) {
            $dialStatus !== null => strtolower($dialStatus) === 'completed' && ($talk ?? 1) > 0 ? CallStatus::Completed : CallStatus::Missed,
            default => match (strtolower((string) $this->string($request, 'CallType'))) {
                'completed' => CallStatus::Completed,
                'client-hangup', 'incomplete', 'call-attempt-failed' => CallStatus::Missed,
                default => CallStatus::InProgress,
            },
        };

        return new CallEvent(
            providerCallId: $sid,
            direction: CallDirection::Inbound,
            status: $status,
            customerNumber: $from,
            agentNumber: Phone::e164($this->string($request, 'DialWhomNumber')),
            startedAt: $this->time($request, 'StartTime'),
            endedAt: $this->time($request, 'EndTime'),
            durationSeconds: $this->int($request, 'Duration'),
            talkSeconds: $status === CallStatus::Completed ? $talk : 0,
            recordingUrl: $this->string($request, 'RecordingUrl'),
            // CallTo is the ExoPhone the call landed on; it tells campaign numbers apart.
            lineNumber: Phone::e164($this->string($request, 'CallTo') ?? $this->string($request, 'To')),
        );
    }

    public function downloadRecording(TelephonySetting $settings, string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! self::allowedHost($host)) {
            throw new TelephonyException('The recording link is not an Exotel address.');
        }

        // Send the account's credentials to Exotel's own servers only, never to storage hosts.
        $http = self::isExotelHost($host)
            ? Http::withBasicAuth((string) $settings->api_key, (string) $settings->api_token)
            : Http::withOptions([]);

        try {
            $response = $http->timeout(120)->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https']]])->get($url);
        } catch (ConnectionException) {
            throw new TelephonyException('The recording could not be downloaded.');
        }

        if (! $response->successful() || $response->body() === '') {
            throw new TelephonyException("The recording could not be downloaded (HTTP {$response->status()}).");
        }

        return $response->body();
    }

    /** Exotel's own hosts, and the storage it keeps recordings on. */
    public static function allowedHost(string $host): bool
    {
        return self::isExotelHost($host) || $host === 's3.amazonaws.com' || str_ends_with($host, '.amazonaws.com');
    }

    private static function isExotelHost(string $host): bool
    {
        foreach (['exotel.com', 'exotel.in'] as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private function string(Request $request, string $key): ?string
    {
        $value = $request->input($key) ?? $request->query($key);

        if (is_array($value) || $value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' || strtolower($value) === 'null' ? null : $value;
    }

    private function int(Request $request, string $key): ?int
    {
        $value = $this->string($request, $key);

        return $value !== null && is_numeric($value) ? max(0, (int) $value) : null;
    }

    private function time(Request $request, string $key): ?CarbonInterface
    {
        $value = $this->string($request, $key);

        if ($value === null) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, self::TIMEZONE)->utc();
        } catch (Throwable) {
            return null;
        }
    }
}
