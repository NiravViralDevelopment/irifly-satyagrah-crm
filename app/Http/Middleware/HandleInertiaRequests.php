<?php

namespace App\Http\Middleware;

use App\Enums\Module;
use App\Enums\PaymentStatus;
use App\Http\Controllers\FollowUps\FollowUpController;
use App\Http\Controllers\Tasks\TaskController;
use App\Http\Presenters\CallPresenter;
use App\Http\Presenters\WhatsAppPresenter;
use App\Models\DemoRequest;
use App\Models\Payment;
use App\Models\Project;
use App\Support\CurrentProject;
use App\Support\Platform;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'company' => fn (): ?array => $this->group($request),
            ],
            // Named projectScope so a page's own "projects" prop can never replace it.
            'projectScope' => fn (): array => $this->projects($request),
            'admin' => fn (): ?array => $request->user()?->isSuperAdmin()
                ? [
                    'pendingPayments' => Payment::query()->where('status', PaymentStatus::Submitted)->count(),
                    'newDemos' => DemoRequest::query()->whereNull('contacted_at')->count(),
                ]
                : null,
            'followUpsDue' => fn (): int => $request->user()?->company?->hasModule(Module::FollowUps)
                ? FollowUpController::dueCount($request->user())
                : 0,
            'tasksDue' => fn (): int => $request->user()?->company?->hasModule(Module::Tasks)
                ? TaskController::dueCount($request->user())
                : 0,
            // Whether Call buttons place calls through the group's telephony account.
            'telephony' => fn (): ?array => $request->user() !== null && $request->user()->company_id !== null
                ? CallPresenter::shared($request->user())
                : null,
            // Whether WhatsApp buttons send through the CRM, and whether it is the demo account.
            'whatsapp' => fn (): ?array => $request->user() !== null && $request->user()->company_id !== null
                ? WhatsAppPresenter::shared($request->user())
                : null,
            'signupsOpen' => fn (): bool => Platform::signupsOpen(),
            // Drop a licensed photo at public/images/login-hero.jpg to show it beside the sign-in form.
            'loginImage' => fn (): ?string => $request->user() === null && is_file(public_path('images/login-hero.jpg')) ? '/images/login-hero.jpg' : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The signed-in person's group: plan, modules, subscription and limits.
     *
     * @return array<string, mixed>|null
     */
    private function group(Request $request): ?array
    {
        $user = $request->user();
        $company = $user?->company;

        if ($company === null) {
            return null;
        }

        return [
            'id' => $company->id,
            'name' => $company->name,
            'logo' => $company->logoUrl(),
            'plan' => $company->plan ? ['code' => $company->plan->code, 'name' => $company->plan->name] : null,
            'modules' => array_map(fn (Module $m): string => $m->value, $company->modules()),
            'subscription' => $company->subscription()->toArray(),
            'canManage' => $user->canManageTeam(),
        ];
    }

    /**
     * Projects for the switcher: the ones this person may work in, and the one chosen.
     *
     * @return array{list: list<array{id: int, name: string}>, current: array{id: int, name: string}|null}
     */
    private function projects(Request $request): array
    {
        $user = $request->user();

        if ($user === null || $user->company_id === null) {
            return ['list' => [], 'current' => null];
        }

        $current = CurrentProject::get();

        return [
            'list' => array_values(Project::query()->accessibleTo($user)->orderBy('name')->get(['id', 'name'])
                ->map(fn (Project $p): array => ['id' => $p->id, 'name' => $p->name])->all()),
            'current' => $current ? ['id' => $current->id, 'name' => $current->name] : null,
        ];
    }
}
