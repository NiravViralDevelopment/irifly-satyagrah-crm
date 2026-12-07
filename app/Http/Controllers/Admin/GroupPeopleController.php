<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use App\Support\Audit;
use App\Support\IndianInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** The super admin looks after a group's people and projects when the group asks for help. */
class GroupPeopleController extends Controller
{
    public function storeUser(Request $request, Company $group): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => IndianInput::mobileDigits($request->input('phone')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', Password::defaults()],
        ], ['email.unique' => 'Someone already uses this email in Irifly.']);

        if (! $group->hasFreeSeat()) {
            throw ValidationException::withMessages([
                'email' => "{$group->name} is using all {$group->userLimit()} users. Add extra users in Subscription first.",
            ]);
        }

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => isset($data['phone']) ? '+91'.$data['phone'] : null,
            'password' => $data['password'],
            'company_id' => $group->id,
            'role' => UserRole::from($data['role']),
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        Audit::log('group.user_added', "{$user->name} ({$user->email}) added to {$group->name} as {$user->role->label()}", $group);
        $this->toast("{$user->name} added.");

        return back();
    }

    public function updateUser(Request $request, Company $group, User $user): RedirectResponse
    {
        abort_unless($user->company_id === $group->id, 404);

        $data = $request->validate([
            'action' => ['required', Rule::in(['password', 'activate', 'deactivate', 'role'])],
            'password' => ['required_if:action,password', 'nullable', 'string', Password::defaults()],
            'role' => ['required_if:action,role', 'nullable', Rule::enum(UserRole::class)],
        ]);

        if ($data['action'] === 'activate' && ! $user->is_active && ! $group->hasFreeSeat()) {
            throw ValidationException::withMessages([
                'action' => "{$group->name} is using all {$group->userLimit()} users. Add extra users first.",
            ]);
        }

        match ($data['action']) {
            'password' => $user->forceFill(['password' => $data['password']])->save(),
            'activate' => $user->forceFill(['is_active' => true])->save(),
            'deactivate' => $user->forceFill(['is_active' => false])->save(),
            'role' => $user->forceFill(['role' => UserRole::from($data['role'])])->save(),
            default => null,
        };

        $what = match ($data['action']) {
            'password' => 'password reset',
            'activate' => 'turned on',
            'deactivate' => 'turned off',
            'role' => 'role set to '.UserRole::from($data['role'])->label(),
            default => 'changed',
        };

        Audit::log('group.user_changed', "{$user->name} in {$group->name}: {$what}", $group, ['user_id' => $user->id]);
        $this->toast("{$user->name}: {$what}.");

        return back();
    }

    public function storeProject(Request $request, Company $group): RedirectResponse
    {
        $data = self::validateProject($request);

        if (! $group->canAddProject()) {
            throw ValidationException::withMessages([
                'name' => "The {$group->plan?->name} plan allows {$group->projectLimit()} projects. Move the group to a bigger plan first.",
            ]);
        }

        $project = new Project($data);
        $project->company_id = $group->id;
        $project->created_by = $request->user()->id;
        $project->save();

        Audit::log('group.project_added', "Project {$project->name} added to {$group->name}", $group);
        $this->toast("{$project->name} added.");

        return back();
    }

    public function updateProject(Request $request, Company $group, Project $project): RedirectResponse
    {
        abort_unless($project->company_id === $group->id, 404);

        $project->fill(self::validateProject($request))->save();
        Audit::log('group.project_updated', "Project {$project->name} in {$group->name} updated", $group);
        $this->toast("{$project->name} saved.");

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    public static function validateProject(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:20'],
            'type' => ['required', Rule::enum(ProjectType::class)],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'locality' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'rera_number' => ['nullable', 'string', 'max:60'],
            'total_units' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'possession_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
