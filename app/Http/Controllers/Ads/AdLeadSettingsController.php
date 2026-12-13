<?php

namespace App\Http\Controllers\Ads;

use App\Ads\DemoAds;
use App\Enums\AdPlatform;
use App\Http\Controllers\Controller;
use App\Models\AdConnection;
use App\Models\AdLead;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings, Ad leads: lead forms from Google Ads (live, through a webhook)
 * and Facebook and Instagram (demo until the group's Meta access is set up),
 * and the latest leads they sent. Demo groups can switch on sample leads and
 * spend for either. Owners and admins only.
 */
class AdLeadSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $company = $this->company($request);

        $linked = Campaign::query()->whereNotNull('ad_platform')->whereNotNull('ad_campaign_id')
            ->groupBy('ad_platform')->selectRaw('ad_platform, count(*) as n')->pluck('n', 'ad_platform');

        return Inertia::render('settings/ad-leads', [
            'isDemoGroup' => $company->is_demo,
            'platforms' => array_map(function (AdPlatform $p) use ($company, $linked): array {
                $c = AdConnection::forCompany($company->id, $p);

                return [
                    'value' => $p->value,
                    'label' => $p->label(),
                    'live' => $p->isLive(),
                    'enabled' => $c->enabled,
                    'demo' => $c->demo,
                    'runsDemo' => $c->runsDemo(),
                    'webhookUrl' => $p === AdPlatform::GoogleAds ? route('ads.webhooks.google') : null,
                    'key' => $p === AdPlatform::GoogleAds ? $c->webhook_key : null,
                    'lastLeadAt' => $c->last_lead_at?->toIso8601String(),
                    'lastTestAt' => $c->last_test_at?->toIso8601String(),
                    'campaigns' => (int) ($linked[$p->value] ?? 0),
                ];
            }, AdPlatform::cases()),
            'recent' => AdLead::query()->with('campaign:id,name')->latest('received_at')->latest('id')->limit(20)->get()
                ->map(fn (AdLead $a): array => [
                    'id' => $a->id,
                    'platform' => $a->platform->label(),
                    'name' => $a->name,
                    'mobile' => $a->mobile,
                    'campaign' => $a->campaign?->name,
                    'outcome' => $a->outcome,
                    'demo' => $a->is_demo,
                    'receivedAt' => $a->received_at->toIso8601String(),
                    'leadId' => $a->lead_id,
                ])->values(),
        ]);
    }

    public function update(Request $request, string $platform): RedirectResponse
    {
        $company = $this->company($request);
        $p = AdPlatform::from($platform);
        $data = $request->validate(['enabled' => ['required', 'boolean'], 'demo' => ['sometimes', 'boolean']]);
        $enabled = (bool) $data['enabled'];
        $demo = (bool) ($data['demo'] ?? false);

        if ($demo && ! $company->is_demo) {
            throw ValidationException::withMessages(['demo' => 'Sample leads are for demo groups only.']);
        }

        if ($enabled && ! $p->isLive() && ! $demo) {
            throw ValidationException::withMessages(['enabled' => "{$p->label()} lead forms can be connected once the group's Meta Business access is set up. Demo groups can switch on sample leads now."]);
        }

        $c = AdConnection::forCompany($company->id, $p);
        $c->forceFill(['enabled' => $enabled, 'demo' => $demo]);
        if ($p === AdPlatform::GoogleAds && $c->webhook_key === null) {
            $c->webhook_key = AdConnection::newKey();
        }
        $c->save();

        $this->toast($enabled ? "{$p->label()} leads switched on." : "{$p->label()} leads switched off.");

        return back();
    }

    /** A new Google Ads key; the old one stops working at once. */
    public function newKey(Request $request): RedirectResponse
    {
        $company = $this->company($request);
        $c = AdConnection::forCompany($company->id, AdPlatform::GoogleAds);
        $c->forceFill(['webhook_key' => AdConnection::newKey()])->save();

        $this->toast('New key made. Paste it into the lead form in Google Ads; the old key no longer works.');

        return back();
    }

    public function demoLead(Request $request, string $platform, DemoAds $demo): RedirectResponse
    {
        $company = $this->company($request);
        $c = AdConnection::forCompany($company->id, AdPlatform::from($platform));
        abort_unless($c->runsDemo(), 403);

        $entry = $demo->lead($c);
        $this->toast("Demo lead from {$c->platform->label()}: {$entry->name}.");

        return back();
    }

    private function company(Request $request): Company
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canManageTeam() && $user->company !== null, 403);

        return $user->company;
    }
}
