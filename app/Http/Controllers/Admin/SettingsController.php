<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Platform settings: how groups pay (UPI), receipt details, grace period and reminders. */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings', [
            'settings' => Platform::all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'upi_vpa' => ['nullable', 'regex:/^[\w.\-]{2,256}@[a-zA-Z][\w]{2,64}$/'],
            'upi_payee_name' => ['nullable', 'string', 'max:60'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'allow_signups' => ['boolean'],
            'reminder_days' => ['required', 'integer', 'min:1', 'max:30'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:20'],
            'invoice_prefix' => ['required', 'regex:/^[A-Z]{2,6}$/'],
        ], [
            'upi_vpa.regex' => 'Enter a UPI ID such as irifly@okhdfcbank.',
            'invoice_prefix.regex' => 'Use 2 to 6 capital letters, such as IRF.',
        ]);

        $data['allow_signups'] = $request->boolean('allow_signups') ? '1' : '0';

        Platform::set($data);
        Audit::log('settings.updated', 'Platform settings updated', null, ['keys' => array_keys($data)]);
        $this->toast('Settings saved.');

        return back();
    }
}
