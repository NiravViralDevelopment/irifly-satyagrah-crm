<?php

namespace App\Http\Controllers\Telephony;

use App\Http\Controllers\Controller;
use App\Models\TelephonySetting;
use App\Models\User;
use App\Telephony\Ai\CallSummarizer;
use App\Telephony\Ai\Transcriber;
use App\Telephony\Phone;
use App\Telephony\TelephonyException;
use App\Telephony\TelephonyManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings, Telephony: the group's Exotel account and how calls are handled.
 * Owners and admins only. The saved API key and token are never sent back to
 * the browser: leaving those fields empty keeps them.
 */
class TelephonySettingsController extends Controller
{
    public function edit(Request $request, Transcriber $transcriber, CallSummarizer $summarizer): Response
    {
        $settings = TelephonySetting::forCompany($this->companyId($request));

        return Inertia::render('settings/telephony', [
            'settings' => [
                'provider' => $settings->provider,
                'enabled' => $settings->enabled,
                'accountSid' => $settings->account_sid,
                'subdomain' => $settings->subdomain,
                'callerId' => $settings->caller_id,
                'hasCredentials' => filled($settings->api_key) && filled($settings->api_token),
                'recordCalls' => $settings->record_calls,
                'transcribeCalls' => $settings->transcribe_calls,
                'missedCallFollowUps' => $settings->missed_call_follow_ups,
                'leadsFromUnknownCallers' => $settings->leads_from_unknown_callers,
                'ready' => $settings->isReady(),
            ],
            // Shown only once saved: the token in them identifies the group.
            'webhooks' => $settings->exists ? [
                'status' => route('telephony.webhooks.status', ['token' => $settings->webhook_token]),
                'incoming' => route('telephony.webhooks.incoming', ['token' => $settings->webhook_token]),
                'route' => route('telephony.webhooks.route', ['token' => $settings->webhook_token]),
            ] : null,
            'regions' => array_map(fn (string $v, string $l): array => ['value' => $v, 'label' => $l], array_keys(TelephonySetting::SUBDOMAINS), TelephonySetting::SUBDOMAINS),
            'ai' => ['transcripts' => $transcriber->isConfigured(), 'summaries' => $summarizer->isConfigured()],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = TelephonySetting::forCompany($this->companyId($request));
        $data = $request->validate([
            'enabled' => ['boolean'],
            'account_sid' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'api_key' => ['nullable', 'string', 'max:200'],
            'api_token' => ['nullable', 'string', 'max:200'],
            'subdomain' => ['required', Rule::in(array_keys(TelephonySetting::SUBDOMAINS))],
            'caller_id' => ['nullable', 'string', 'max:20'],
            'record_calls' => ['boolean'],
            'transcribe_calls' => ['boolean'],
            'missed_call_follow_ups' => ['boolean'],
            'leads_from_unknown_callers' => ['boolean'],
        ], [
            'account_sid.regex' => 'The account SID has letters, numbers, dashes and underscores only.',
        ]);

        $callerId = isset($data['caller_id']) ? Phone::e164($data['caller_id']) : null;

        if (filled($data['caller_id'] ?? null) && $callerId === null) {
            throw ValidationException::withMessages(['caller_id' => 'Enter the ExoPhone number, such as 080 4718 2345.']);
        }

        $settings->fill([
            'enabled' => (bool) ($data['enabled'] ?? false),
            'account_sid' => $data['account_sid'] ?? null,
            'subdomain' => $data['subdomain'],
            'caller_id' => $callerId,
            'record_calls' => (bool) ($data['record_calls'] ?? false),
            'transcribe_calls' => (bool) ($data['transcribe_calls'] ?? false),
            'missed_call_follow_ups' => (bool) ($data['missed_call_follow_ups'] ?? false),
            'leads_from_unknown_callers' => (bool) ($data['leads_from_unknown_callers'] ?? false),
        ]);

        foreach (['api_key', 'api_token'] as $secret) {
            if (filled($data[$secret] ?? null)) {
                $settings->setAttribute($secret, trim((string) $data[$secret]));
            }
        }

        if ($settings->enabled && ! $settings->isReadyToEnable()) {
            throw ValidationException::withMessages(['enabled' => 'Fill in the account SID, API key, API token and ExoPhone before turning calls on.']);
        }

        $settings->save();
        $this->toast('Telephony settings saved.');

        return back();
    }

    /** Check the account details with the provider, without placing a call. */
    public function test(Request $request, TelephonyManager $telephony): RedirectResponse
    {
        $settings = TelephonySetting::forCompany($this->companyId($request));

        if (! $settings->exists || blank($settings->account_sid) || blank($settings->api_key) || blank($settings->api_token)) {
            $this->toast('Save the account SID, API key and API token first.', 'error');

            return back();
        }

        try {
            $telephony->provider($settings->provider)->verify($settings);
        } catch (TelephonyException $e) {
            $this->toast($e->getMessage(), 'error');

            return back();
        }

        $this->toast('Exotel accepted the account details.');

        return back();
    }

    /** Owners and admins of a group only. */
    private function companyId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canManageTeam() && $user->company_id !== null, 403);

        return (int) $user->company_id;
    }
}
