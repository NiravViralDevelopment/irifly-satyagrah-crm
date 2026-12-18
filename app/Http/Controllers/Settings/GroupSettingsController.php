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
 * The group's logo and emails, for owners and admins. The logo shows at the
 * top right of every page for everyone in the group.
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
                'dailySalesReport' => $company->daily_sales_report,
            ],
        ]);
    }

    /** The group's emails: for now, the evening report to managers. */
    public function updateEmails(Request $request): RedirectResponse
    {
        $company = $this->group($request);
        $data = $request->validate(['daily_sales_report' => ['required', 'boolean']]);

        $company->forceFill(['daily_sales_report' => (bool) $data['daily_sales_report']])->save();

        $this->toast($company->daily_sales_report ? 'Managers will get the evening report.' : 'The evening report is off.');

        return back();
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
