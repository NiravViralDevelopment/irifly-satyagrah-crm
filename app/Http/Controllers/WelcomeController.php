<?php

namespace App\Http\Controllers;

use App\Enums\Module;
use App\Models\DemoRequest;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\DemoRequested;
use App\Support\IndianInput;
use App\Support\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * The public landing page: what Irifly does, the live plans and prices, and a
 * demo request form whose requests reach the super admins.
 */
class WelcomeController extends Controller
{
    /** Drop a licensed photo here to show it behind the hero. */
    public const HERO_PHOTO = 'images/landing-hero.jpg';

    /**
     * Short names for the pricing table. Declared as a method so a module
     * missing from the list falls back to its own name instead of failing.
     *
     * @return array<string, string>
     */
    private static function names(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'leads' => 'Leads',
            'customers' => 'Customers',
            'properties' => 'Properties and project units',
            'inquiries' => 'Inquiries',
            'follow_ups' => 'Follow-ups',
            'tasks' => 'Tasks',
            'site_visits' => 'Site visits',
            'deals' => 'Sales and bookings',
            'documents' => 'Documents',
            'reports' => 'Reports',
            'expenses' => 'Expenses',
            'users_roles' => 'custom roles',
            'branches' => 'branches',
            'construction' => 'Construction',
            'telephony' => 'Cloud calling and call recordings',
        ];
    }

    public function show(): Response
    {
        return Inertia::render('welcome', [
            'plans' => Plan::query()->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get()
                ->map(function (Plan $plan): array {
                    $modules = array_values(array_filter(array_map(fn (string $v): ?Module => Module::tryFrom($v), $plan->modules ?? [])));
                    // Falls back to the module's own label, so a module added to a plan
                    // without a short name here can never break the public page.
                    $names = self::names();
                    $name = fn (Module $m): string => $names[$m->value] ?? $m->label();

                    return [
                        'code' => $plan->code,
                        'name' => $plan->name,
                        'description' => $plan->description,
                        'monthlyPrice' => $plan->monthly_price,
                        'yearlyPrice' => $plan->yearly_price,
                        'userLimit' => $plan->user_limit,
                        'projectLimit' => $plan->project_limit,
                        'modules' => array_map($name, array_values(array_filter($modules, fn (Module $m): bool => $m->isBuilt()))),
                        'upcoming' => array_map($name, array_values(array_filter($modules, fn (Module $m): bool => ! $m->isBuilt()))),
                    ];
                })->all(),
            'contact' => [
                'email' => Platform::get('support_email') ?: null,
                'phone' => Platform::get('support_phone') ?: null,
                'business' => Platform::get('business_name'),
            ],
            'heroPhoto' => is_file(public_path(self::HERO_PHOTO)) ? '/'.self::HERO_PHOTO : null,
            'teamSizes' => DemoRequest::TEAM_SIZES,
        ]);
    }

    public function demo(Request $request): RedirectResponse
    {
        // A hidden field people never fill in; bots usually do. Look successful, save nothing.
        if (filled($request->input('website'))) {
            return back();
        }

        $request->merge(['mobile' => IndianInput::mobileDigits($request->input('mobile'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'business' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:80'],
            'team_size' => ['nullable', Rule::in(DemoRequest::TEAM_SIZES)],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Enter your name.',
            'mobile.required' => 'Enter your mobile number so we can call you.',
            'mobile.regex' => 'Enter a 10-digit Indian mobile number.',
        ]);

        $demo = DemoRequest::query()->create([...$data, 'mobile' => '+91'.$data['mobile'], 'ip' => $request->ip()]);

        $admins = User::query()->where('is_super_admin', true)->where('is_active', true)->get();

        try {
            Notification::send($admins, new DemoRequested($demo));
        } catch (Throwable $e) {
            // The request is saved and shows in the console even if the email cannot go out.
            report($e);
        }

        $this->toast('Thank you. We will call you within a working day.');

        return back();
    }
}
