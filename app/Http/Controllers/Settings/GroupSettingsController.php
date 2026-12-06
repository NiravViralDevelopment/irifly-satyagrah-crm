<?php

namespace App\Http\Controllers\Settings;

use App\Actions\StoreProfileImage;
use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The group's logo, for owners and admins. It shows in the menu's project
 * switcher for everyone in the group.
 */
class GroupSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $company = $this->group($request);

        return Inertia::render('settings/group', [
            'group' => [
                'name' => $company->name,
                'logo' => $company->logoUrl(),
                'plan' => $company->plan?->name,
            ],
        ]);
    }

    public function updateLogo(Request $request, StoreProfileImage $store): RedirectResponse
    {
        $company = $this->group($request);
        $request->validate(StoreProfileImage::rules('logo'), StoreProfileImage::messages('logo'));

        $company->forceFill([
            'logo_path' => $store->handle($request->file('logo'), "companies/{$company->id}/logo", $company->logo_path, square: false),
        ])->save();

        $this->toast('Group logo updated.');

        return back();
    }

    public function destroyLogo(Request $request): RedirectResponse
    {
        $company = $this->group($request);
        StoreProfileImage::delete($company->logo_path);
        $company->forceFill(['logo_path' => null])->save();

        $this->toast('Group logo removed.');

        return back();
    }

    /** Owners and admins of a group only. */
    private function group(Request $request): Company
    {
        $user = $request->user();
        abort_unless($user->company_id !== null && $user->canManageTeam(), 403);

        return $user->company;
    }
}
