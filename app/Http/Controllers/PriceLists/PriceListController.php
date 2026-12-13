<?php

namespace App\Http\Controllers\PriceLists;

use App\Enums\DocumentCategory;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\ProjectField;
use App\Support\ProjectNames;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Price lists to share with buyers. Everyone can copy or send one;
 * owners, admins and managers make and change them.
 */
class PriceListController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $projectId = CurrentProject::id();

        $lists = self::visible($user)
            ->when($projectId !== null, fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('project_id')->orWhere('project_id', $projectId)))
            ->orderByDesc('is_active')->latest('id')->get();

        return Inertia::render('price-lists/index', [
            'lists' => $lists->map(fn (PriceList $l): array => [
                ...self::present($l),
                'notes' => $l->notes,
                'showBooked' => $l->show_booked,
                'units' => $l->units()->where('status', PropertyStatus::Available)->count(),
                'brochures' => $l->brochures()->count(),
                'views' => $l->views,
                'lastViewedAt' => $l->last_viewed_at?->toIso8601String(),
            ])->values()->all(),
            'projects' => Project::query()->when($user->restrictedProjectIds() !== null, fn ($q) => $q->whereIn('id', $user->restrictedProjectIds() ?? []))
                ->orderBy('name')->get(['id', 'name'])
                ->map(fn (Project $p): array => ['value' => (string) $p->id, 'label' => $p->name])->all(),
            'brochureCategory' => DocumentCategory::Brochure->value,
            'company' => $user->company?->name,
            'can' => ['manage' => $user->canManageLeads()],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = self::manager($request);
        $list = new PriceList(self::validated($request, $user));
        $list->company_id = (int) $user->company_id;
        $list->created_by = $user->id;
        $list->save();

        $this->toast("{$list->title} is ready to share.");

        return back();
    }

    public function update(Request $request, PriceList $priceList): RedirectResponse
    {
        $user = self::manager($request);
        abort_unless($priceList->isInProjectsOf($user), 404);
        $priceList->fill(self::validated($request, $user))->save();

        $this->toast("{$priceList->title} saved.");

        return back();
    }

    public function destroy(Request $request, PriceList $priceList): RedirectResponse
    {
        $user = self::manager($request);
        abort_unless($priceList->isInProjectsOf($user), 404);
        $priceList->delete();

        $this->toast("{$priceList->title} removed. Its link no longer opens.");

        return back();
    }

    /**
     * What the lead page needs to send a list on WhatsApp.
     *
     * @return array{id: int, title: string, project: array{id: int, name: string}|null, url: string, isActive: bool}
     */
    public static function present(PriceList $l): array
    {
        return [
            'id' => $l->id,
            'title' => $l->title,
            'project' => ProjectNames::ref($l->project_id),
            'url' => $l->url(),
            'isActive' => $l->is_active,
        ];
    }

    /** @return Builder<PriceList> */
    public static function visible(User $user): Builder
    {
        return PriceList::query()->withinProjectsOf($user);
    }

    /**
     * @return array<string, mixed>
     */
    private static function validated(Request $request, User $user): array
    {
        $request->merge(['project_id' => $request->filled('project_id') ? $request->input('project_id') : null]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'project_id' => ProjectField::rules($user),
            'notes' => ['nullable', 'string', 'max:1000'],
            'show_booked' => ['boolean'],
            'is_active' => ['boolean'],
        ], ['project_id.exists' => ProjectField::MESSAGE]);

        return $data + ['show_booked' => false, 'is_active' => true];
    }

    private static function manager(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canManageLeads(), 403);

        return $user;
    }
}
