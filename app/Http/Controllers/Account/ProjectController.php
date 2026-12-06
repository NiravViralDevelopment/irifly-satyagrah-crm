<?php

namespace App\Http\Controllers\Account;

use App\Actions\Projects\GenerateUnits;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Admin\GroupPeopleController;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PlatformPresenter;
use App\Http\Requests\UnitSpec;
use App\Models\Project;
use App\Models\User;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The group's projects (sites). Owners and admins add and edit them and choose
 * who works on each; everyone can switch between the projects they work in.
 */
class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $company = $user->company;

        return Inertia::render('projects/index', [
            'projects' => Project::query()->accessibleTo($user)
                ->with('members')
                ->withCount([
                    'properties',
                    'properties as available_count' => fn ($q) => $q->where('status', PropertyStatus::Available),
                    'leads',
                    'inquiries',
                ])
                ->orderBy('name')->get()
                ->map(fn (Project $p): array => PlatformPresenter::project($p))->all(),
            'team' => User::query()->where('company_id', $user->company_id)->where('is_active', true)->orderBy('name')->get()
                ->map(fn (User $u): array => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'role' => $u->role?->label(),
                    'seesAll' => $u->role?->canManageTeam() ?? false,
                ])->all(),
            'limit' => $company->projectLimit(),
            'planName' => $company->plan?->name,
            'options' => PlatformPresenter::options(),
            'can' => ['manage' => $user->canManageTeam()],
        ]);
    }

    public function store(Request $request, GenerateUnits $generate): RedirectResponse
    {
        abort_unless($request->user()->canManageTeam(), 403);
        $company = $request->user()->company;
        $data = GroupPeopleController::validateProject($request);
        $units = UnitSpec::validate($request, required: false);

        if (! $company->canAddProject()) {
            throw ValidationException::withMessages([
                'name' => "Your {$company->plan?->name} plan allows {$company->projectLimit()} ".($company->projectLimit() === 1 ? 'project' : 'projects').'. Upgrade in Subscription to add more.',
            ]);
        }

        $project = new Project($data);
        $project->created_by = $request->user()->id;
        $project->save();

        if ($units !== null) {
            ['created' => $created] = $generate->handle($project, $units, $request->user());
            $project->forceFill(['total_units' => $project->total_units ?? $created])->save();
            $this->toast("{$project->name} added with {$created} ".($created === 1 ? 'unit' : 'units').' in Properties.');

            return back();
        }

        $this->toast("{$project->name} added.");

        return back();
    }

    /** Add a batch of numbered units to a project; numbers it already has are skipped. */
    public function units(Request $request, Project $project, GenerateUnits $generate): RedirectResponse
    {
        abort_unless($request->user()->canManageTeam(), 403);
        $spec = UnitSpec::validate($request, required: true);

        ['created' => $created, 'skipped' => $skipped] = $generate->handle($project, $spec, $request->user());

        $this->toast($created === 0
            ? 'Those unit numbers are already in this project.'
            : "{$created} ".($created === 1 ? 'unit' : 'units')." added to {$project->name}".($skipped > 0 ? ", {$skipped} already there." : '.'));

        return back();
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canManageTeam(), 403);

        $project->fill(GroupPeopleController::validateProject($request))->save();
        $this->toast("{$project->name} saved.");

        return back();
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canManageTeam(), 403);

        $project->delete();

        if (CurrentProject::id() === $project->id) {
            CurrentProject::set(null);
        }

        $this->toast("{$project->name} removed. Its leads, listings and inquiries stay in the group.");

        return back();
    }

    /** Who is limited to this project. Owners and admins always see every project. */
    public function members(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canManageTeam(), 403);

        $data = $request->validate([
            'user_ids' => ['present', 'array'],
            'user_ids.*' => ['integer', Rule::exists('users', 'id')->where('company_id', $request->user()->company_id)],
        ]);

        $project->members()->sync($data['user_ids']);
        $this->toast("Team for {$project->name} saved.");

        return back();
    }

    /** The project switcher. */
    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate(['project_id' => ['nullable', 'integer']]);
        $id = $data['project_id'] ?? null;

        if ($id !== null) {
            abort_unless(Project::query()->accessibleTo($request->user())->whereKey($id)->exists(), 404);
        }

        CurrentProject::set($id);

        return back();
    }
}
