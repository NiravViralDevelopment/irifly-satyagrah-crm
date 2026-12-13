<?php

namespace App\Http\Controllers\Campaigns;

use App\Actions\Campaigns\CampaignStats;
use App\Enums\AdPlatform;
use App\Enums\LeadSource;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignRequest;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\ProjectNames;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Campaigns, what was spent on each, and what each brought in, with the
 * enquiry-form link to put in its ads. Owners, admins and managers only.
 */
class CampaignController extends Controller
{
    public function index(Request $request): Response
    {
        $user = self::manager($request);
        $projectId = CurrentProject::id();

        $campaigns = Campaign::query()
            ->withinProjectsOf($user)
            ->when($projectId !== null, fn ($q) => $q->where(fn ($q) => $q->whereNull('project_id')->orWhere('project_id', $projectId)))
            ->orderByDesc('is_active')
            ->latest('id')
            ->get();

        $stats = CampaignStats::for(array_values($campaigns->pluck('id')->map(fn ($id): int => (int) $id)->all()), (int) $user->company_id);
        $base = route('enquiry.show', $user->company->slug);

        $rows = $campaigns->map(function (Campaign $c) use ($stats, $base): array {
            $s = $stats[$c->id];

            return [
                'id' => $c->id,
                'name' => $c->name,
                'code' => $c->code,
                'source' => ['value' => $c->source->value, 'label' => $c->source->label()],
                'project' => ProjectNames::ref($c->project_id),
                'startsOn' => $c->starts_on?->toDateString(),
                'endsOn' => $c->ends_on?->toDateString(),
                'spend' => $c->spend,
                'isActive' => $c->is_active,
                'notes' => $c->notes,
                'phoneNumber' => $c->phone_number,
                'adPlatform' => $c->ad_platform ? ['value' => $c->ad_platform->value, 'label' => $c->ad_platform->label()] : null,
                'adCampaignId' => $c->ad_campaign_id,
                'spendSynced' => $c->spend_synced_at !== null,
                'link' => $base.'?c='.$c->code,
                ...$s,
                ...CampaignStats::ratios($c->spend, $s),
            ];
        })->values()->all();

        $totals = ['spend' => 0, 'leads' => 0, 'visits' => 0, 'converted' => 0, 'bookings' => 0, 'bookedValue' => 0, 'calls' => 0];
        foreach ($rows as $r) {
            foreach (array_keys($totals) as $k) {
                $totals[$k] += $r[$k];
            }
        }

        return Inertia::render('campaigns/index', [
            'campaigns' => $rows,
            'totals' => $totals + CampaignStats::ratios($totals['spend'], $totals),
            'formLink' => $base,
            'sources' => LeadSource::options(),
            'adPlatforms' => AdPlatform::options(),
            'canConnectAds' => $user->canManageTeam(),
            // Tracking numbers only mean something when calls go through the CRM.
            'telephony' => $user->company->hasModule(Module::Telephony),
            'projects' => Project::query()->when($user->restrictedProjectIds() !== null, fn ($q) => $q->whereIn('id', $user->restrictedProjectIds() ?? []))
                ->orderBy('name')->get(['id', 'name'])
                ->map(fn (Project $p): array => ['value' => (string) $p->id, 'label' => $p->name])->all(),
        ]);
    }

    public function store(CampaignRequest $request): RedirectResponse
    {
        $user = self::manager($request);
        $data = $request->campaignData();

        $campaign = new Campaign($data);
        $campaign->company_id = (int) $user->company_id;
        $campaign->code = $data['code'] ?? Campaign::codeFor($data['name'], (int) $user->company_id);
        $campaign->created_by = $user->id;
        $campaign->save();

        $this->toast("{$campaign->name} added. Use its link in your ads to track the leads it brings.");

        return back();
    }

    public function update(CampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $user = self::manager($request);
        abort_unless($campaign->isInProjectsOf($user), 404);
        $data = $request->campaignData();

        $campaign->fill($data);
        $campaign->code = $data['code'] ?? Campaign::codeFor($data['name'], (int) $user->company_id, $campaign->id);
        $campaign->save();

        $this->toast("{$campaign->name} saved.");

        return back();
    }

    public function destroy(Request $request, Campaign $campaign): RedirectResponse
    {
        $user = self::manager($request);
        abort_unless($campaign->isInProjectsOf($user), 404);
        $leads = $campaign->leads()->count();

        if ($leads > 0) {
            $this->toast("{$campaign->name} has {$leads} ".($leads === 1 ? 'lead' : 'leads').'. Switch it off instead, so its numbers stay in the reports.', 'error');

            return back();
        }

        $campaign->delete();
        $this->toast("{$campaign->name} removed.");

        return back();
    }

    private static function manager(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canManageLeads(), 403);

        return $user;
    }
}
