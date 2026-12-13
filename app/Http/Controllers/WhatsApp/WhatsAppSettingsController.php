<?php

namespace App\Http\Controllers\WhatsApp;

use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\WhatsAppTrigger;
use App\Http\Controllers\Controller;
use App\Http\Presenters\WhatsAppPresenter;
use App\Models\Company;
use App\Models\User;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use App\Telephony\Phone;
use App\WhatsApp\WhatsAppException;
use App\WhatsApp\WhatsAppManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings, WhatsApp: the group's WhatsApp Business account, which automatic
 * messages go out, and the wording of each template. Owners and admins only.
 * Demo groups can use the demo account, which records messages without
 * sending them; a real group connects its own provider.
 */
class WhatsAppSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $company = $this->company($request);
        $settings = WhatsAppSetting::forCompany($company->id);
        WhatsAppTemplate::ensureDefaults($company->id);

        return Inertia::render('settings/whatsapp', [
            'settings' => [
                'provider' => $settings->provider,
                'enabled' => $settings->enabled,
                'senderNumber' => $settings->sender_number,
                'accountId' => $settings->account_id,
                'hasApiKey' => filled($settings->api_key),
                'ready' => $settings->isReady(),
                'automatic' => array_map(fn (WhatsAppTrigger $t): array => [
                    'key' => $t->value,
                    'label' => $t->label(),
                    'when' => $t->when(),
                    'on' => (bool) $settings->getAttribute($t->value),
                ], WhatsAppTrigger::automatic()),
            ],
            'isDemoGroup' => $company->is_demo,
            'providers' => array_map(
                fn (string $value, array $p): array => [
                    'value' => $value,
                    'label' => $p['label'],
                    'available' => $p['available'] && ($value !== 'demo' || $company->is_demo),
                ],
                array_keys(WhatsAppManager::PROVIDERS),
                WhatsAppManager::PROVIDERS,
            ),
            'templates' => WhatsAppTemplate::query()->orderBy('id')->get()->map(fn (WhatsAppTemplate $t): array => WhatsAppPresenter::template($t))->values(),
            'placeholders' => array_map(fn (string $k, string $v): array => ['key' => $k, 'label' => $v], array_keys(WhatsAppTemplate::PLACEHOLDERS), WhatsAppTemplate::PLACEHOLDERS),
            'hasPhone' => $request->user()?->phone !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = $this->company($request);
        $settings = WhatsAppSetting::forCompany($company->id);
        $usable = array_keys(array_filter(
            WhatsAppManager::PROVIDERS,
            fn (array $p, string $value): bool => $p['available'] && ($value !== 'demo' || $company->is_demo),
            ARRAY_FILTER_USE_BOTH,
        ));

        $data = $request->validate([
            'provider' => ['required', Rule::in(array_keys(WhatsAppManager::PROVIDERS))],
            'enabled' => ['boolean'],
            'sender_number' => ['nullable', 'string', 'max:20'],
            'account_id' => ['nullable', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'max:500'],
            ...collect(WhatsAppTrigger::automatic())->mapWithKeys(fn (WhatsAppTrigger $t): array => [$t->value => ['boolean']])->all(),
        ]);

        if (! in_array($data['provider'], $usable, true)) {
            throw ValidationException::withMessages(['provider' => $data['provider'] === 'demo'
                ? 'The demo account is only for demo groups.'
                : WhatsAppManager::PROVIDERS[$data['provider']]['label'].' is not connected to Irifly yet. Ask Irifly support when your account is ready.']);
        }

        $sender = isset($data['sender_number']) ? Phone::e164($data['sender_number']) : null;

        if (filled($data['sender_number'] ?? null) && $sender === null) {
            throw ValidationException::withMessages(['sender_number' => 'Enter the WhatsApp Business number, such as 98200 41123.']);
        }

        $settings->fill([
            'provider' => $data['provider'],
            'enabled' => (bool) ($data['enabled'] ?? false),
            'sender_number' => $sender,
            'account_id' => $data['account_id'] ?? null,
            ...collect(WhatsAppTrigger::automatic())->mapWithKeys(fn (WhatsAppTrigger $t): array => [$t->value => (bool) ($data[$t->value] ?? false)])->all(),
        ]);

        if (filled($data['api_key'] ?? null)) {
            $settings->api_key = trim((string) $data['api_key']);
        }

        $settings->forceFill(['company_id' => $company->id])->save();
        $this->toast(match (true) {
            ! $settings->enabled => 'WhatsApp settings saved. Messages are off.',
            $settings->isDemo() => 'WhatsApp is on in demo mode. Messages are recorded, not sent.',
            default => 'WhatsApp settings saved.',
        });

        return back();
    }

    /** Send a test message to the signed-in person's own mobile. */
    public function test(Request $request, WhatsAppService $whatsapp): RedirectResponse
    {
        $this->company($request);
        /** @var User $user */
        $user = $request->user();

        if ($user->phone === null) {
            $this->toast('Add your mobile under Settings, Profile first.', 'error');

            return back();
        }

        try {
            $message = $whatsapp->send($user, "This is a test message from Irifly. WhatsApp is working for {$user->company?->name}.", WhatsAppTrigger::Manual, $user);
        } catch (WhatsAppException $e) {
            $this->toast($e->getMessage(), 'error');

            return back();
        }

        $this->toast($message->is_demo ? 'Demo: the test message is recorded under WhatsApp, not sent.' : 'Test message sent to your WhatsApp.');

        return back();
    }

    public function updateTemplate(Request $request, WhatsAppTemplate $template): RedirectResponse
    {
        $this->company($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $template->forceFill($data)->save();
        $this->toast('Template saved.');

        return back();
    }

    public function resetTemplate(Request $request, WhatsAppTemplate $template): RedirectResponse
    {
        $this->company($request);
        $default = WhatsAppTemplate::DEFAULTS[$template->key] ?? null;
        abort_if($default === null, 404);

        $template->forceFill(['name' => $default['name'], 'body' => $default['body']])->save();
        $this->toast('Template set back to the original wording.');

        return back();
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $company = $this->company($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:1000'],
        ]);

        (new WhatsAppTemplate)->forceFill([
            'company_id' => $company->id,
            'key' => 'custom_'.Str::lower(Str::random(10)),
            'name' => $data['name'],
            'body' => $data['body'],
            'category' => 'marketing',
        ])->save();

        $this->toast('Template added. Salespeople can pick it when sending a WhatsApp.');

        return back();
    }

    public function destroyTemplate(Request $request, WhatsAppTemplate $template): RedirectResponse
    {
        $this->company($request);
        abort_unless(str_starts_with($template->key, 'custom_'), 403);

        $template->delete();
        $this->toast('Template deleted.');

        return back();
    }

    /** Owners and admins of a group only. */
    private function company(Request $request): Company
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canManageTeam() && $user->company !== null, 403);

        return $user->company;
    }
}
