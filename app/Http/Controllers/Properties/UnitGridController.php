<?php

namespace App\Http\Controllers\Properties;

use App\Enums\BookingStatus;
use App\Enums\Module;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentProject;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every unit of one project on one screen, coloured by whether it is
 * available, booked or sold, grouped by block and laid out floor by floor
 * where floors are known.
 */
class UnitGridController extends Controller
{
    /** Enough for the largest township a group is likely to run. */
    public const MAX_UNITS = 3000;

    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate(['project' => ['nullable', 'integer']]);

        $projects = Project::query()->accessibleTo($user)->orderBy('name')->get(['id', 'name', 'locality', 'city']);
        $counts = Property::query()->visibleTo($user)->whereNotNull('project_id')
            ->selectRaw('project_id, COUNT(*) as units')->groupBy('project_id')->pluck('units', 'project_id');

        // Choosing a project here is the same as choosing it in the switcher.
        if ($request->filled('project') && $projects->contains('id', (int) $request->query('project'))) {
            CurrentProject::set((int) $request->query('project'));
        }

        $project = CurrentProject::get()
            ?? $projects->first(fn (Project $p): bool => ($counts[$p->id] ?? 0) > 0)
            ?? $projects->first();

        $units = $project === null ? [] : $this->units($user, $project);

        return Inertia::render('units/grid', [
            'project' => $project === null ? null : [
                'id' => $project->id,
                'name' => $project->name,
                'place' => trim(implode(', ', array_filter([$project->locality, $project->city]))) ?: null,
            ],
            'projects' => $projects->map(fn (Project $p): array => [
                'value' => (string) $p->id,
                'label' => $p->name.' ('.((int) ($counts[$p->id] ?? 0)).' units)',
            ])->values()->all(),
            'units' => $units,
            'truncated' => count($units) >= self::MAX_UNITS,
            'statuses' => array_map(
                fn (PropertyStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                PropertyStatus::cases(),
            ),
            'can' => [
                'sell' => (bool) $user->company?->hasModule(Module::Deals),
                'manageProjects' => $user->canManageTeam(),
            ],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function units(User $user, Project $project): array
    {
        $properties = Property::query()->visibleTo($user)
            ->where('project_id', $project->id)
            ->with('dealCustomer:id,name')
            ->limit(self::MAX_UNITS)
            ->get();

        $sales = Booking::query()->visibleTo($user)
            ->whereIn('property_id', $properties->pluck('id'))
            ->where('status', '!=', BookingStatus::Cancelled)
            ->with('customer:id,name')
            ->get(['id', 'reference', 'property_id', 'customer_id', 'status'])
            ->keyBy('property_id');

        $rows = $properties->map(function (Property $p) use ($sales): array {
            $own = trim((string) $p->unit_number);
            $number = $own !== '' ? $own : $p->reference;
            $sale = $sales->get($p->id);

            return [
                'id' => $p->id,
                'number' => $number,
                'block' => $own !== '' ? self::block($own) : null,
                'name' => $p->name,
                'reference' => $p->reference,
                'type' => $p->property_type->label(),
                'bedrooms' => $p->bedrooms,
                'floor' => $p->floor,
                'area' => $p->area !== null && $p->area !== '' ? $p->area.' '.$p->area_unit->label() : null,
                'facing' => $p->facing?->label(),
                'price' => $p->price,
                'status' => $p->status->value,
                'customer' => $sale?->customer?->name ?? $p->dealCustomer?->name,
                'sale' => $sale === null ? null : ['id' => $sale->id, 'reference' => $sale->reference],
            ];
        })->all();

        usort($rows, fn (array $a, array $b): int => strnatcasecmp((string) $a['number'], (string) $b['number']));

        return array_values($rows);
    }

    /**
     * The block or tower a unit number names: "B-101" and "B101" are in B,
     * "T2/1203" in T2. Plain numbers belong to no block.
     */
    public static function block(string $number): ?string
    {
        if (preg_match('/^([A-Za-z]+\d*)\s*[-\/ ]\s*\d/', $number, $m) === 1) {
            return strtoupper($m[1]);
        }

        if (preg_match('/^([A-Za-z]+)\d/', $number, $m) === 1) {
            return strtoupper($m[1]);
        }

        return null;
    }
}
