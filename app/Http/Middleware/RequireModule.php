<?php

namespace App\Http\Middleware;

use App\Enums\Module;
use App\Models\Plan;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "module:deals": the group's plan must include the module.
 * Otherwise the page explains which plans include it.
 */
class RequireModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $company = $request->user()?->company;
        $required = Module::from($module);

        if ($company === null || $company->hasModule($required)) {
            return $next($request);
        }

        return Inertia::render('module-locked', [
            'module' => ['value' => $required->value, 'label' => $required->label(), 'description' => $required->description()],
            'plans' => Plan::query()->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get()
                ->filter(fn (Plan $plan): bool => $plan->includes($required))
                ->map(fn (Plan $plan): array => ['code' => $plan->code, 'name' => $plan->name, 'monthlyPrice' => $plan->monthly_price])
                ->values()->all(),
            'currentPlan' => $company->plan?->name,
            'canUpgrade' => $request->user()->canManageTeam(),
        ])->toResponse($request);
    }
}
