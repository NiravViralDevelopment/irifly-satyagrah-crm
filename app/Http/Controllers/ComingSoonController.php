<?php

namespace App\Http\Controllers;

use App\Enums\Module;
use App\Http\Middleware\RequireModule;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Modules from the product plan whose screens are not built yet. A module the
 * group's plan does not include shows the locked page instead, so the sidebar
 * tells the same story as the plan.
 */
class ComingSoonController extends Controller
{
    /** URL slug => module. */
    public const MAP = [
        'follow-ups' => Module::FollowUps,
        'site-visits' => Module::SiteVisits,
        'agents' => Module::Agents,
        'deals' => Module::Deals,
        'tasks' => Module::Tasks,
        'documents' => Module::Documents,
        'expenses' => Module::Expenses,
        'reports' => Module::Reports,
        'roles' => Module::UsersRoles,
        'branches' => Module::Branches,
    ];

    public const SLUGS = ['follow-ups', 'site-visits', 'agents', 'deals', 'tasks', 'documents', 'expenses', 'reports', 'roles', 'branches'];

    public function __invoke(Request $request, string $module): Response|HttpResponse
    {
        $required = self::MAP[$module];

        if (! $request->user()->company->hasModule($required)) {
            return app(RequireModule::class)->handle($request, fn () => abort(404), $required->value);
        }

        return Inertia::render('coming-soon', [
            'module' => $module,
            'label' => $required->label(),
            'description' => $required->description(),
        ]);
    }
}
