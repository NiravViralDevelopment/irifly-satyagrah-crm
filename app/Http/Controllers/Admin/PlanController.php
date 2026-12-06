<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PlatformPresenter;
use App\Models\Plan;
use App\Support\Audit;
use App\Support\IndianInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Subscription plans: price, user and project limits, and included modules.
 * Changes apply to every group on the plan; prices apply to their next payment.
 */
class PlanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/plans/index', [
            'plans' => Plan::query()->withCount('companies')->orderBy('sort_order')->get()
                ->map(fn (Plan $p): array => PlatformPresenter::plan($p, withUsage: true))->all(),
            'options' => PlatformPresenter::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = new Plan;
        $plan->fill($this->validated($request))->save();
        Audit::log('plan.created', "Plan {$plan->name} created");
        $this->toast("{$plan->name} plan added.");

        return back();
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->fill($this->validated($request, $plan))->save();
        Audit::log('plan.updated', "Plan {$plan->name} updated", null, ['changes' => array_keys($plan->getChanges())]);
        $this->toast("{$plan->name} plan saved.");

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Plan $plan = null): array
    {
        $request->merge([
            'monthly_price' => IndianInput::rupees($request->input('monthly_price')),
            'yearly_price' => IndianInput::rupees($request->input('yearly_price')),
            'code' => strtolower(trim((string) $request->input('code'))),
        ]);

        $data = $request->validate([
            'code' => ['required', 'regex:/^[a-z0-9_\-]{2,40}$/', Rule::unique('plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'monthly_price' => ['required', 'integer', 'min:0'],
            'yearly_price' => ['nullable', 'integer', 'min:0'],
            'user_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'project_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => [Rule::enum(Module::class)],
            'is_active' => ['boolean'],
            'is_public' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ], [
            'code.regex' => 'Use 2 to 40 lower-case letters, numbers, hyphens or underscores.',
            'modules.required' => 'Choose at least one module.',
        ]);

        $data['monthly_price'] *= 100;
        $data['yearly_price'] = $data['yearly_price'] === null ? null : $data['yearly_price'] * 100;
        $data['modules'] = array_values(array_intersect(array_column(Module::cases(), 'value'), $data['modules']));
        $data['sort_order'] ??= 0;

        return $data;
    }
}
