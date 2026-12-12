<?php

namespace App\Http\Controllers\Team;

use App\Actions\Team\DeactivateUser;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\TeamMemberRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Users and roles: the people who work in a company account.
 */
class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        $actor = $request->user();
        $company = $actor->company;
        $closed = [LeadStatus::Converted->value, LeadStatus::Lost->value];

        $users = User::query()
            ->where('company_id', $actor->company_id)
            ->withCount(['assignedLeads as open_leads' => fn ($q) => $q->whereNotIn('status', $closed)])
            ->orderByDesc('is_active')
            ->orderByRaw("case role when 'owner' then 0 when 'admin' then 1 when 'manager' then 2 else 3 end")
            ->orderBy('name')
            ->get();


        return Inertia::render('users/index', [
            'users' => $users->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'initials' => $u->initials(),
                'avatar' => $u->avatar,
                'role' => $u->role ? ['value' => $u->role->value, 'label' => $u->role->label()] : null,
                'isActive' => (bool) $u->is_active,
                'isYou' => $u->is($actor),
                'openLeads' => (int) $u->getAttribute('open_leads'),
                'createdAt' => $u->created_at?->toIso8601String(),
                'canUpdate' => $actor->can('update', $u),
            ])->all(),
            'seats' => [
                'used' => $users->where('is_active', true)->count(),
                'limit' => $company->userLimit(),
                'plan' => $company->plan->name ?? 'current',
            ],
            'roles' => array_map(
                fn (UserRole $r): array => ['value' => $r->value, 'label' => $r->label()],
                $actor->role?->assignableRoles() ?? [],
            ),
            'can' => ['create' => $actor->can('create', User::class)],
            // Mirrors Password::defaults() in AppServiceProvider.
            'passwordHint' => app()->isProduction()
                ? 'At least 12 characters, with upper and lower case letters, a number and a symbol.'
                : 'At least 8 characters.',
        ]);
    }

    public function store(TeamMemberRequest $request): RedirectResponse
    {
        $company = $request->user()->company;

        if (! $company->hasFreeSeat()) {
            throw ValidationException::withMessages([
                'form' => "Your {$this->planName($company)} plan allows {$company->userLimit()} active users. Turn someone off or upgrade the plan to add more.",
            ]);
        }

        $user = new User;
        $user->forceFill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'phone' => $request->phoneE164(),
            'company_id' => $company->id,
            'role' => UserRole::from($request->validated('role')),
            'is_active' => true,
            // Added by the company's owner or admin, who vouches for the address.
            'email_verified_at' => now(),
        ])->save();

        $this->toast("{$user->name} added. Share their email and password with them.");

        return back();
    }

    public function update(TeamMemberRequest $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'name' => $request->validated('name'),
            'phone' => $request->phoneE164(),
            'role' => UserRole::from($request->validated('role')),
        ])->save();

        $this->toast('Changes saved.');

        return back();
    }

    public function password(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill(['password' => $data['password']])->save();

        $this->toast("New password set for {$user->name}.");

        return back();
    }

    public function active(Request $request, User $user, DeactivateUser $deactivate): RedirectResponse
    {
        Gate::authorize('update', $user);
        $actor = $request->user();

        $data = $request->validate([
            'active' => ['required', 'boolean'],
            'hand_over_to' => [
                'nullable', 'integer', Rule::notIn([$user->id]),
                Rule::exists('users', 'id')->where('company_id', $actor->company_id)->where('is_active', true),
            ],
        ], [
            'hand_over_to.exists' => 'Choose an active person in your company.',
            'hand_over_to.not_in' => 'Choose someone other than the person you are turning off.',
        ]);

        if ($request->boolean('active')) {
            if (! $user->is_active) {
                $company = $actor->company;

                if (! $company->hasFreeSeat()) {
                    throw ValidationException::withMessages([
                        'active' => "Your {$this->planName($company)} plan allows {$company->userLimit()} active users. Turn someone off or upgrade the plan first.",
                    ]);
                }

                $user->forceFill(['is_active' => true])->save();
            }

            $this->toast("{$user->name} can sign in again.");

            return back();
        }

        $handOver = isset($data['hand_over_to']) ? User::find((int) $data['hand_over_to']) : null;
        $moved = $deactivate->handle($user, $handOver, $actor);

        $leads = $moved === 1 ? '1 open lead' : "{$moved} open leads";
        $this->toast(match (true) {
            $moved === 0 => "{$user->name} is turned off.",
            $handOver !== null => "{$user->name} is turned off. {$leads} moved to {$handOver->name}.",
            default => "{$user->name} is turned off. {$leads} ".($moved === 1 ? 'is' : 'are').' now unassigned.',
        });

        return back();
    }

    private function planName(Company $company): string
    {
        return $company->plan->name ?? 'current';
    }
}
