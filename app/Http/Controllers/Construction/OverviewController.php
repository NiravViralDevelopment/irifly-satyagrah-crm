<?php

namespace App\Http\Controllers\Construction;

use App\Enums\InspectionResult;
use App\Enums\MilestoneStatus;
use App\Enums\SiteExpenseCategory;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ConstructionPresenter;
use App\Models\ConstructionMilestone;
use App\Models\ConstructionParty;
use App\Models\LabourEntry;
use App\Models\Project;
use App\Models\QualityInspection;
use App\Models\SiteExpense;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\SiteProgress;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The construction dashboard (module 88): how far each project has got, what
 * is running late, what site work has cost, and what needs attention.
 */
class OverviewController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $tz = CurrentCompany::timezone();
        $today = CarbonImmutable::now($tz);
        $todayDate = $today->toDateString();
        $projectId = CurrentProject::id();
        $monthStart = $today->startOfMonth()->toDateString();

        $milestones = ConstructionMilestone::query()
            ->withinProjectsOf($user)
            ->inProject($projectId)
            ->with('contractor')
            ->inOrder()
            ->get();

        $late = $milestones->filter(fn (ConstructionMilestone $m): bool => $m->isLate($todayDate));

        $labour = LabourEntry::query()->withinProjectsOf($user)->inProject($projectId);
        $expenses = SiteExpense::query()->withinProjectsOf($user)->inProject($projectId);

        $checks = QualityInspection::query()
            ->withinProjectsOf($user)
            ->inProject($projectId)
            ->whereIn('result', [InspectionResult::Rework, InspectionResult::Failed, InspectionResult::Pending])
            ->with('milestone')
            ->orderByDesc('inspected_on')
            ->limit(8)
            ->get();

        return Inertia::render('construction/overview', [
            'scope' => CurrentProject::get()?->name,
            'projects' => $this->projects($milestones, $todayDate),
            'summary' => [
                'stages' => $milestones->count(),
                'inProgress' => $milestones->where('status', MilestoneStatus::InProgress)->count(),
                'done' => $milestones->where('status', MilestoneStatus::Done)->count(),
                'late' => $late->count(),
                'labourCostThisMonth' => (int) (clone $labour)->whereDate('worked_on', '>=', $monthStart)->sum('amount'),
                'spendThisMonth' => (int) (clone $expenses)->whereDate('spent_on', '>=', $monthStart)->sum('amount'),
                'labourCostAll' => (int) (clone $labour)->sum('amount'),
                'spendAll' => (int) (clone $expenses)->sum('amount'),
                'contractors' => ConstructionParty::query()->where('kind', 'contractor')->where('is_active', true)->count(),
                'vendors' => ConstructionParty::query()->where('kind', 'vendor')->where('is_active', true)->count(),
            ],
            'late' => array_values($late
                ->sortBy(fn (ConstructionMilestone $m): string => $m->planned_end?->toDateString() ?? '')
                ->take(8)
                ->map(fn (ConstructionMilestone $m): array => ConstructionPresenter::milestone($m, $todayDate))
                ->all()),
            'dueSoon' => array_values($milestones
                ->filter(fn (ConstructionMilestone $m): bool => $m->status->isOpen()
                    && $m->planned_end !== null
                    && $m->planned_end->toDateString() >= $todayDate
                    && $m->planned_end->toDateString() <= $today->addDays(30)->toDateString())
                ->sortBy(fn (ConstructionMilestone $m): string => $m->planned_end?->toDateString() ?? '')
                ->take(8)
                ->map(fn (ConstructionMilestone $m): array => ConstructionPresenter::milestone($m, $todayDate))
                ->all()),
            'checks' => array_values($checks->map(ConstructionPresenter::inspection(...))->all()),
            'spendByCategory' => $this->spendByCategory($expenses),
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }

    /**
     * Progress per project, weighted by each stage's weight.
     *
     * @param  Collection<int, ConstructionMilestone>  $milestones
     * @return list<array<string, mixed>>
     */
    private function projects($milestones, string $today): array
    {
        $names = Project::query()->withTrashed()->pluck('name', 'id');

        return array_values($milestones
            ->groupBy('project_id')
            ->map(fn ($group, int|string $id): array => [
                'id' => (int) $id,
                'name' => (string) ($names[(int) $id] ?? 'Removed project'),
                'progress' => SiteProgress::overall(array_values($group
                    ->map(fn (ConstructionMilestone $m): array => ['progress' => $m->progress, 'weight' => $m->weight])
                    ->all())),
                'stages' => $group->count(),
                'done' => $group->where('status', MilestoneStatus::Done)->count(),
                'late' => $group->filter(fn (ConstructionMilestone $m): bool => $m->isLate($today))->count(),
            ])
            ->sortByDesc('progress')
            ->values()
            ->all());
    }

    /**
     * @param  Builder<SiteExpense>  $expenses
     * @return list<array{value: string, label: string, amount: int}>
     */
    private function spendByCategory($expenses): array
    {
        return array_values((clone $expenses)
            ->get(['category', 'amount'])
            ->groupBy(fn (SiteExpense $e): string => $e->category->value)
            ->map(fn ($group, string $value): array => [
                'value' => $value,
                'label' => SiteExpenseCategory::from($value)->label(),
                'amount' => (int) $group->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all());
    }
}
