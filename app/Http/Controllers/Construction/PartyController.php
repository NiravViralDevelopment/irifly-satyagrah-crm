<?php

namespace App\Http\Controllers\Construction;

use App\Http\Controllers\Controller;
use App\Http\Presenters\ConstructionPresenter;
use App\Http\Requests\ConstructionPartyRequest;
use App\Models\ConstructionParty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Contractors and vendors (modules 91 and 97): the firms a site works with.
 * They belong to the group, not to one project.
 */
class PartyController extends Controller
{
    public const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        $user = $request->user();

        $filters = array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'kind' => ['nullable', 'string', Rule::in(['contractor', 'vendor'])],
            'active' => ['nullable', 'string', Rule::in(['yes', 'no'])],
        ]), fn ($v): bool => $v !== null && $v !== '');

        $base = ConstructionParty::query();

        $counts = (clone $base)->toBase()
            ->selectRaw('kind, count(*) as total')
            ->groupBy('kind')
            ->pluck('total', 'kind')
            ->map(fn ($n): int => (int) $n);

        $parties = (clone $base)->filter($filters)
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('construction/parties', [
            'parties' => [
                'data' => array_map(ConstructionPresenter::party(...), $parties->items()),
                'meta' => [
                    'currentPage' => $parties->currentPage(),
                    'lastPage' => $parties->lastPage(),
                    'perPage' => $parties->perPage(),
                    'total' => $parties->total(),
                    'from' => $parties->firstItem(),
                    'to' => $parties->lastItem(),
                ],
                'links' => ['prev' => $parties->previousPageUrl(), 'next' => $parties->nextPageUrl()],
            ],
            'counts' => (object) $counts->all(),
            'filters' => (object) $filters,
            'options' => ConstructionPresenter::options(),
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }

    public function store(ConstructionPartyRequest $request): RedirectResponse
    {
        $party = new ConstructionParty($request->validated());
        $party->company_id = $request->user()->company_id;
        $party->created_by = $request->user()->id;
        $party->save();

        $this->toast("{$party->name} added.");

        return back();
    }

    public function update(ConstructionPartyRequest $request, ConstructionParty $party): RedirectResponse
    {
        $party->fill($request->validated())->save();
        $this->toast("{$party->name} saved.");

        return back();
    }

    public function destroy(Request $request, ConstructionParty $party): RedirectResponse
    {
        Gate::authorize('manageConstruction');

        // Work and spending already recorded against the firm stay on record.
        $name = $party->name;
        $party->delete();
        $this->toast("{$name} removed. Anything already recorded against them stays.");

        return back();
    }
}
