<?php

namespace App\Http\Controllers\Construction;

use App\Actions\Construction\MoveStock;
use App\Enums\StockMovementKind;
use App\Http\Controllers\Controller;
use App\Http\Presenters\MaterialPresenter;
use App\Http\Requests\StockMovementRequest;
use App\Models\Material;
use App\Models\StockMovement;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\StockLedger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Stock on site (module 94) and material issued to the work or returned from
 * it (module 98).
 *
 * Every movement is kept, so the balance of any material is always explained
 * by the entries behind it.
 */
class StockController extends Controller
{
    public const PER_PAGE = 30;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $projectId = CurrentProject::id();
        $today = CarbonImmutable::now(CurrentCompany::timezone())->toDateString();
        $monthStart = CarbonImmutable::parse($today)->startOfMonth()->toDateString();

        $filters = array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'kind' => ['nullable', 'string'],
            'material_id' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]), fn ($v): bool => $v !== null && $v !== '');

        $base = StockMovement::query()->withinProjectsOf($user)->inProject($projectId);

        $movements = (clone $base)
            ->filter($filters)
            ->with(['material', 'order', 'milestone', 'party'])
            ->orderByDesc('happened_on')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $held = MaterialController::positions($user, $projectId);
        $materials = Material::query()->orderBy('name')->get();

        $inHand = array_values($materials
            ->map(fn (Material $m): array => MaterialPresenter::material($m, $held[$m->id] ?? null))
            ->filter(fn (array $row): bool => $row['inHand'] !== 0 || $row['isLow'])
            ->all());

        $issuedThisMonth = (int) (clone $base)
            ->where('kind', StockMovementKind::Issue)
            ->whereDate('happened_on', '>=', $monthStart)
            ->sum('amount');

        return Inertia::render('construction/stock', [
            'scope' => CurrentProject::get()?->name,
            'movements' => [
                'data' => array_map(MaterialPresenter::movement(...), $movements->items()),
                'meta' => [
                    'currentPage' => $movements->currentPage(),
                    'lastPage' => $movements->lastPage(),
                    'perPage' => $movements->perPage(),
                    'total' => $movements->total(),
                    'from' => $movements->firstItem(),
                    'to' => $movements->lastItem(),
                ],
                'links' => ['prev' => $movements->previousPageUrl(), 'next' => $movements->nextPageUrl()],
            ],
            'inHand' => $inHand,
            'summary' => [
                'stockValue' => array_sum(array_column($held, 'value')),
                'low' => count(array_filter($inHand, fn (array $row): bool => (bool) $row['isLow'])),
                'issuedThisMonth' => abs($issuedThisMonth),
                'receivedThisMonth' => (int) (clone $base)
                    ->where('kind', StockMovementKind::Receipt)
                    ->whereDate('happened_on', '>=', $monthStart)
                    ->sum('amount'),
            ],
            'filters' => (object) $filters,
            'projects' => MilestoneController::projectChoices($user),
            'materials' => MaterialController::choices($user, $projectId),
            'milestones' => SiteLogController::milestoneChoices($user, $projectId),
            'parties' => SiteLogController::partyChoices(),
            'options' => MaterialPresenter::options(),
            'defaultProjectId' => $projectId,
            'today' => $today,
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }

    public function store(StockMovementRequest $request, MoveStock $stock): RedirectResponse
    {
        $movement = $stock->record($request->movementData(), $request->user());

        $this->toast(match ($movement->kind) {
            StockMovementKind::Receipt => 'Delivery taken in.',
            StockMovementKind::Issue => 'Material issued to the work.',
            StockMovementKind::Return_ => 'Material returned to store.',
            StockMovementKind::Adjustment => 'Stock adjusted.',
        });

        return back();
    }

    public function destroy(Request $request, StockMovement $movement, MoveStock $stock): RedirectResponse
    {
        Gate::authorize('manageConstruction');

        $label = $movement->kind->label();
        $stock->remove($movement);
        $this->toast("{$label} entry removed. Later entries keep the value they were recorded at.");

        return back();
    }

    /** What one material stands at on this project, with its history. */
    public function show(Request $request, Material $material): Response
    {
        $user = $request->user();
        $projectId = CurrentProject::id();

        $movements = StockMovement::query()
            ->withinProjectsOf($user)
            ->inProject($projectId)
            ->where('material_id', $material->id)
            ->with(['order', 'milestone', 'party', 'material'])
            ->orderByDesc('happened_on')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $position = StockLedger::of(array_values($movements
            ->map(fn (StockMovement $m): array => [
                'kind' => $m->kind->value,
                'quantity' => $m->quantity,
                'amount' => $m->amount,
            ])
            ->all()));

        return Inertia::render('construction/material', [
            'scope' => CurrentProject::get()?->name,
            'material' => MaterialPresenter::material($material, ['inHand' => $position['inHand'], 'value' => $position['value']]),
            'position' => $position,
            'movements' => array_values($movements->map(MaterialPresenter::movement(...))->all()),
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }
}
