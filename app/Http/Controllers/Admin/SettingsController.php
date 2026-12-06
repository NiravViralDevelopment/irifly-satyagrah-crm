<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\Audit;
use App\Support\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Platform settings: how groups pay (UPI), billing details, trials, grace and reminders. */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings', [
            'settings' => Platform::all(),
            'plans' => Plan::query()->orderBy('sort_order')->get(['code', 'name'])
                ->map(fn (Plan $p): array => ['value' => $p->code, 'label' => $p->name])->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'business_gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i'],
            'upi_vpa' => ['nullable', 'regex:/^[\w.\-]{2,256}@[a-zA-Z][\w]{2,64}$/'],
            'upi_payee_name' => ['nullable', 'string', 'max:60'],
            'gst_percent' => ['required', 'numeric', 'min:0', 'max:28'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'trial_days' => ['required', 'integer', 'min:1', 'max:90'],
            'trial_plan' => ['required', Rule::exists('plans', 'code')],
            'allow_signups' => ['boolean'],
            'reminder_days' => ['required', 'integer', 'min:1', 'max:30'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:20'],
            'invoice_prefix' => ['required', 'regex:/^[A-Z]{2,6}$/'],
        ], [
            'upi_vpa.regex' => 'Enter a UPI ID such as irifly@okhdfcbank.',
            'business_gstin.regex' => 'Enter a 15-character GSTIN, such as 27ABCDE1234F1Z5.',
            'invoice_prefix.regex' => 'Use 2 to 6 capital letters, such as IRF.',
        ]);

        $data['allow_signups'] = $request->boolean('allow_signups') ? '1' : '0';
        $data['business_gstin'] = isset($data['business_gstin']) ? strtoupper($data['business_gstin']) : null;

        Platform::set($data);
        Audit::log('settings.updated', 'Platform settings updated', null, ['keys' => array_keys($data)]);
        $this->toast('Settings saved.');

        return back();
    }
}
