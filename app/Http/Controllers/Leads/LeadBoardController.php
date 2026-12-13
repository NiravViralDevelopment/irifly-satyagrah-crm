<?php

namespace App\Http\Controllers\Leads;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Models\Lead;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The pipeline as a board: one column per status. Cards are dragged between
 * columns to change status (PATCH leads/{lead}/status).
 */
class LeadBoardController extends Controller
{
    /** Cards loaded per column. The column header shows the full count. */
    public const COLUMN_LIMIT = 50;

    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Lead::class);
        $user = $request->user();
        $filters = Arr::except(LeadController::validatedFilters($request), ['status', 'sort']);

        $base = Lead::query()->visibleTo($user)->inProject(CurrentProject::id())->filter($filters, CurrentCompany::timezone());

        // Count and the sum of the top of each budget (paise) per column.
        $totals = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total, sum(coalesce(budget_to, budget_from, 0)) as budget')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $columns = array_map(function (LeadStatus $status) use ($base, $totals): array {
            $count = (int) ($totals[$status->value]->total ?? 0);

            $leads = $count === 0 ? [] : (clone $base)
                ->where('status', $status->value)
                ->with(['assignee', 'campaign'])
                // Open stages: who to call next. Closed stages: most recently closed.
                ->when(
                    $status->isClosed(),
                    fn ($q) => $q->latest('updated_at')->latest('id'),
                    fn ($q) => $q->sorted('followup'),
                )
                ->limit(self::COLUMN_LIMIT)
                ->get()
                ->map(fn (Lead $lead): array => LeadPresenter::summary($lead))
                ->all();

            return [
                'status' => ['value' => $status->value, 'label' => $status->label(), 'tone' => $status->tone()],
                'count' => $count,
                'budget' => (int) ($totals[$status->value]->budget ?? 0),
                'leads' => $leads,
            ];
        }, LeadStatus::cases());

        return Inertia::render('leads/board', [
            'columns' => $columns,
            'filters' => (object) $filters,
            'team' => LeadPresenter::team($user),
            'options' => LeadPresenter::options(),
            'propertyChoices' => PropertyPresenter::choices(),
            'limit' => self::COLUMN_LIMIT,
            'can' => [
                'create' => $user->can('create', Lead::class),
                'manage' => $user->can('manage', Lead::class),
            ],
        ]);
    }
}
