<?php

namespace App\Http\Controllers\Construction;

use App\Actions\Construction\SaveMilestone;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ConstructionPresenter;
use App\Http\Requests\MilestoneRequest;
use App\Models\ConstructionMilestone;
use App\Models\ConstructionParty;
use App\Models\Project;
use App\Models\QualityInspection;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\SiteProgress;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Site progress (modules 89, 90 and 100): the stages of work on a project,
 * the progress reported against them, and the checks on finished work.
 */
class MilestoneController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = CarbonImmutable::now(CurrentCompany::timezone())->toDateString();
        $projectId = CurrentProject::id();

        $milestones = ConstructionMilestone::query()
            ->withinProjectsOf($user)
            ->inProject($projectId)
            ->with(['contractor'])
            ->inOrder()
            ->get();

        $inspections = QualityInspection::query()
            ->withinProjectsOf($user)
            ->inProject($projectId)
            ->with(['milestone'])
            ->orderByDesc('inspected_on')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $byProject = $milestones->groupBy('project_id');
        $projectNames = Project::query()->withTrashed()->pluck('name', 'id');

        return Inertia::render('construction/milestones', [
            'scope' => CurrentProject::get()?->name,
            'milestones' => array_values($milestones->map(fn (ConstructionMilestone $m): array => ConstructionPresenter::milestone($m, $today))->all()),
            'progressByProject' => array_values($byProject
                ->map(fn ($group, int|string $id): array => [
                    'id' => (int) $id,
                    'name' => (string) ($projectNames[(int) $id] ?? 'Removed project'),
                    'progress' => SiteProgress::overall(array_values($group
                        ->map(fn (ConstructionMilestone $m): array => ['progress' => $m->progress, 'weight' => $m->weight])
                        ->all())),
                    'stages' => $group->count(),
                    'late' => $group->filter(fn (ConstructionMilestone $m): bool => $m->isLate($today))->count(),
                ])
                ->values()
                ->all()),
            'inspections' => array_values($inspections->map(ConstructionPresenter::inspection(...))->all()),
            'projects' => self::projectChoices($user),
            'contractors' => self::contractorChoices($user),
            'options' => ConstructionPresenter::options(),
            'defaultProjectId' => $projectId,
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }

    public function store(MilestoneRequest $request, SaveMilestone $save): RedirectResponse
    {
        $milestone = $save->create($request->validated(), $request->user());
        $this->toast("Stage \"{$milestone->name}\" added.");

        return back();
    }

    public function update(MilestoneRequest $request, ConstructionMilestone $milestone, SaveMilestone $save): RedirectResponse
    {
        $save->update($milestone, $request->validated(), $request->user());
        $this->toast('Stage saved.');

        return back();
    }

    /** Report progress on a stage as at a date. */
    public function report(Request $request, ConstructionMilestone $milestone, SaveMilestone $save): RedirectResponse
    {
        Gate::authorize('manageConstruction');

        $data = $request->validate([
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'reported_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'reported_on.before_or_equal' => 'Progress cannot be reported for a day that has not come yet.',
        ]);

        $save->report($milestone, (int) $data['progress'], $data['reported_on'], $data['note'] ?? null, $request->user());
        $this->toast("{$milestone->name} is now {$data['progress']}% done.");

        return back();
    }

    public function destroy(Request $request, ConstructionMilestone $milestone): RedirectResponse
    {
        Gate::authorize('manageConstruction');
        $name = $milestone->name;
        $milestone->delete();
        $this->toast("Stage \"{$name}\" removed.");

        return back();
    }

    /**
     * Projects this person can reach, for the forms.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function projectChoices(User $user): array
    {
        return array_values(Project::query()
            ->accessibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Project $p): array => ['value' => (string) $p->id, 'label' => $p->name])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function contractorChoices(User $user): array
    {
        return array_values(ConstructionParty::query()
            ->where('kind', 'contractor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'trade'])
            ->map(fn (ConstructionParty $p): array => [
                'value' => (string) $p->id,
                'label' => $p->trade ? "{$p->name}, {$p->trade}" : $p->name,
            ])
            ->all());
    }
}
