<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\AutoAssignLead;
use App\Http\Controllers\Controller;
use App\Http\Presenters\LeadPresenter;
use App\Models\LeadAssignmentSetting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Owners and admins: who new leads go to automatically. */
class LeadAssignmentSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $companyId = $this->companyId($request);
        $setting = LeadAssignmentSetting::forCompany($companyId);
        $open = AutoAssignLead::openCounts($companyId);
        $next = $setting->enabled ? AutoAssignLead::next($setting) : null;

        $people = User::query()->where('company_id', $companyId)->where('is_active', true)
            ->with('projects:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => LeadPresenter::agent($u) + [
                'openLeads' => $open[$u->id] ?? 0,
                'projects' => $u->canManageTeam() ? [] : $u->projects->map(fn ($p): string => $p->name)->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('settings/lead-assignment', [
            'settings' => [
                'enabled' => $setting->enabled,
                'userIds' => $setting->userIds(),
                'maxOpenLeads' => $setting->max_open_leads,
            ],
            'people' => $people,
            'next' => $next !== null ? LeadPresenter::agent($next) : null,
            'hasProjects' => Project::query()->exists(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $companyId = $this->companyId($request);
        $data = $request->validate([
            'enabled' => ['boolean'],
            'user_ids' => ['array'],
            'user_ids.*' => ['integer', Rule::exists('users', 'id')->where('company_id', $companyId)->where('is_active', true)],
            'max_open_leads' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ], ['user_ids.*.exists' => 'Choose active members of your team.']);

        $ids = array_values(array_unique(array_map('intval', $data['user_ids'] ?? [])));
        $enabled = (bool) ($data['enabled'] ?? false);

        if ($enabled && $ids === []) {
            throw ValidationException::withMessages(['user_ids' => 'Choose at least one person to give leads to.']);
        }

        $setting = LeadAssignmentSetting::forCompany($companyId);
        $setting->fill([
            'enabled' => $enabled,
            'user_ids' => $ids,
            'max_open_leads' => $data['max_open_leads'] ?? null,
        ])->save();

        $this->toast($enabled ? 'New leads will be handed out automatically.' : 'Automatic assignment is off.');

        return back();
    }

    private function companyId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canManageTeam() && $user->company_id !== null, 403);

        return (int) $user->company_id;
    }
}
