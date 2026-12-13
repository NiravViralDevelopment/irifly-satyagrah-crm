<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\RecordEnquiry;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Project;
use App\Support\IndianInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public enquiry form a group links from its ads and website:
 * /enquire/{group}?c={campaign code}&utm_source=... Each enquiry becomes a
 * lead (or a note on the lead that number already has), tagged with the
 * campaign and UTM tags. No sign-in; throttled, with a hidden field that
 * catches form-filling bots.
 */
class EnquiryController extends Controller
{
    public function show(Request $request, string $company): Response
    {
        $group = self::group($company);
        $campaign = self::campaign($group, (string) $request->query('c', ''), (string) $request->query('utm_campaign', ''));

        return Inertia::render('public/enquiry', [
            'slug' => $group->slug,
            'company' => ['name' => $group->name, 'logo' => $group->logoUrl(), 'phone' => $group->phone],
            'campaign' => $campaign ? ['code' => $campaign->code, 'name' => $campaign->name] : null,
            'projects' => self::projects($group),
            'projectId' => $campaign?->project_id,
            'utm' => collect(RecordEnquiry::UTM_KEYS)
                ->mapWithKeys(fn (string $k): array => [$k => mb_substr((string) $request->query($k, ''), 0, 150)])
                ->filter(fn (string $v): bool => $v !== '')
                ->all(),
            'sent' => (bool) $request->session()->get('enquiry_sent'),
        ]);
    }

    public function store(Request $request, string $company, RecordEnquiry $record): RedirectResponse
    {
        $group = self::group($company);

        // Bots fill every field; people never see this one.
        if ($request->filled('website')) {
            return back()->with('enquiry_sent', true);
        }

        $request->merge(['mobile' => IndianInput::mobileDigits($request->input('mobile'))]);
        $projectIds = array_column(self::projects($group), 'value');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'project_id' => ['nullable', Rule::in($projectIds)],
            'message' => ['nullable', 'string', 'max:1000'],
            'c' => ['nullable', 'string', 'max:40'],
            ...array_fill_keys(RecordEnquiry::UTM_KEYS, ['nullable', 'string', 'max:150']),
        ], [
            'mobile.regex' => 'Enter a 10-digit Indian mobile number.',
            'mobile.required' => 'Enter your mobile number so we can call you back.',
        ]);

        $campaign = self::campaign($group, (string) ($data['c'] ?? ''), (string) ($data['utm_campaign'] ?? ''));

        $record->handle($group, [
            'name' => $data['name'],
            'mobile' => '+91'.$data['mobile'],
            'email' => isset($data['email']) ? strtolower(trim($data['email'])) : null,
            'project_id' => isset($data['project_id']) ? (int) $data['project_id'] : null,
            'message' => $data['message'] ?? null,
        ], $campaign, array_map('strval', array_filter(array_intersect_key($data, array_flip(RecordEnquiry::UTM_KEYS)))));

        return back()->with('enquiry_sent', true);
    }

    /** A group taking enquiries: open, with lead management on its plan. */
    private static function group(string $slug): Company
    {
        $group = Company::query()->where('slug', $slug)->first();

        abort_if($group === null || ! $group->subscription()->allowsAccess() || ! $group->hasModule(Module::Leads), 404);

        return $group;
    }

    /** The campaign by its code, or by a utm_campaign that matches a code; switched-off campaigns are ignored. */
    private static function campaign(Company $group, string $code, string $utmCampaign): ?Campaign
    {
        $codes = array_values(array_filter(array_map(fn (string $c): string => strtolower(trim($c)), [$code, $utmCampaign])));

        if ($codes === []) {
            return null;
        }

        return Campaign::query()->withoutGlobalScopes()
            ->where('company_id', $group->id)
            ->where('is_active', true)
            ->whereIn('code', $codes)
            ->orderByRaw('code = ? desc', [$codes[0]])
            ->first();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function projects(Company $group): array
    {
        return array_values(Project::query()->withoutGlobalScopes()
            ->where('company_id', $group->id)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Project $p): array => ['value' => (string) $p->id, 'label' => $p->name])
            ->all());
    }
}
