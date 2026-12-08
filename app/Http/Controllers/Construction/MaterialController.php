<?php

namespace App\Http\Controllers\Construction;

use App\Http\Controllers\Controller;
use App\Http\Presenters\MaterialPresenter;
use App\Http\Requests\MaterialRequest;
use App\Models\Material;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The materials catalogue (module 93) and what each one stands at on site
 * (module 94).
 *
 * The catalogue is the group's, shared across projects; the stock figures
 * beside it follow the project switcher.
 */
class MaterialController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $projectId = CurrentProject::id();

        $filters = array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string'],
            'active' => ['nullable', 'string'],
            'low' => ['nullable', 'string'],
        ]), fn ($v): bool => $v !== null && $v !== '');

        $materials = Material::query()
            ->filter($filters)
            ->orderBy('name')
            ->get();

        $held = self::positions($user, $projectId);

        $rows = $materials
            ->map(fn (Material $m): array => MaterialPresenter::material($m, $held[$m->id] ?? null))
            ->when(
                ($filters['low'] ?? null) === 'yes',
                fn ($list) => $list->filter(fn (array $row): bool => (bool) $row['isLow']),
            );

        return Inertia::render('construction/materials', [
            'scope' => CurrentProject::get()?->name,
            'materials' => array_values($rows->all()),
            'summary' => [
                'materials' => $materials->count(),
                'stockValue' => array_sum(array_column($held, 'value')),
                'low' => $materials->filter(fn (Material $m): bool => StockLedger::isLow($held[$m->id]['inHand'] ?? 0, $m->reorder_level))->count(),
            ],
            'filters' => (object) $filters,
            'options' => MaterialPresenter::options(),
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }

    public function store(MaterialRequest $request): RedirectResponse
    {
        $material = new Material($request->materialData());
        $material->company_id = $request->user()->company_id;
        $material->created_by = $request->user()->id;
        $material->save();

        $this->toast("{$material->name} added to the catalogue.");

        return back();
    }

    public function update(MaterialRequest $request, Material $material): RedirectResponse
    {
        $material->fill($request->materialData())->save();
        $this->toast("{$material->name} saved.");

        return back();
    }

    public function destroy(Request $request, Material $material): RedirectResponse
    {
        Gate::authorize('manageConstruction');

        $name = $material->name;
        $material->delete();
        $this->toast("{$name} removed from the catalogue. Its stock history is kept.");

        return back();
    }

    /**
     * What the project holds of every material, keyed by material id. One query
     * for the lot rather than one per material.
     *
     * @return array<int, array{inHand: int, value: int}>
     */
    public static function positions(User $user, ?int $projectId): array
    {
        $rows = StockMovement::query()
            ->withinProjectsOf($user)
            ->inProject($projectId)
            ->selectRaw('material_id, SUM(quantity) as in_hand, SUM(amount) as held_value')
            ->groupBy('material_id')
            ->get();

        $held = [];

        foreach ($rows as $row) {
            $held[(int) $row->material_id] = [
                'inHand' => (int) $row->getAttribute('in_hand'),
                'value' => max(0, (int) $row->getAttribute('held_value')),
            ];
        }

        return $held;
    }

    /**
     * Materials for a dropdown, each with what the project holds of it.
     *
     * @return list<array{value: string, label: string, unit: string, rate: int, inHand: int}>
     */
    public static function choices(User $user, ?int $projectId): array
    {
        $held = self::positions($user, $projectId);

        return array_values(Material::query()
            ->active()
            ->orderBy('name')
            ->get()
            ->map(fn (Material $m): array => [
                'value' => (string) $m->id,
                'label' => $m->code ? "{$m->name} ({$m->code})" : $m->name,
                'unit' => $m->unit->short(),
                'rate' => $m->rate,
                'inHand' => $held[$m->id]['inHand'] ?? 0,
            ])
            ->all());
    }
}
