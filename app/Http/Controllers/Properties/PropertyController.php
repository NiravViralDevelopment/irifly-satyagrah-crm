<?php

namespace App\Http\Controllers\Properties;

use App\Actions\Properties\PropertyMatcher;
use App\Actions\Properties\SaveProperty;
use App\Actions\Properties\StorePropertyImages;
use App\Enums\ListingType;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Http\Controllers\Controller;
use App\Http\Presenters\DocumentPresenter;
use App\Http\Presenters\InquiryPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Http\Presenters\TaskPresenter;
use App\Http\Requests\PropertyRequest;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyActivity;
use App\Models\PropertyImage;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\IndianInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Property management (module 4): listings for sale, rent and lease.
 */
class PropertyController extends Controller
{
    public const PER_PAGE = 24;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Property::class);
        $user = $request->user();
        $filters = self::validatedFilters($request);
        $query = self::queryFilters($filters);

        $base = Property::query()->visibleTo($user)->inProject(CurrentProject::id())->filter(Arr::except($query, ['status', 'sort']));

        $counts = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($n): int => (int) $n);

        $properties = (clone $base)
            ->when($filters['status'] ?? null, fn ($q, string $s) => $q->where('status', $s))
            ->with(['cover', 'assignee', 'dealCustomer'])
            ->withCount('images')
            ->sorted($filters['sort'] ?? (CurrentProject::id() !== null ? 'unit' : null))
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('properties/index', [
            'properties' => [
                'data' => array_map(PropertyPresenter::summary(...), $properties->items()),
                'meta' => [
                    'currentPage' => $properties->currentPage(),
                    'lastPage' => $properties->lastPage(),
                    'perPage' => $properties->perPage(),
                    'total' => $properties->total(),
                    'from' => $properties->firstItem(),
                    'to' => $properties->lastItem(),
                ],
                'links' => ['prev' => $properties->previousPageUrl(), 'next' => $properties->nextPageUrl()],
            ],
            'counts' => (object) $counts->all(),
            'filters' => (object) $filters,
            'cities' => Property::query()->visibleTo($user)->whereNotNull('city')->where('city', '!=', '')
                ->distinct()->orderBy('city')->limit(100)->pluck('city')->all(),
            'team' => LeadPresenter::team($user),
            'owners' => self::ownerChoices($user),
            'options' => PropertyPresenter::options(),
            'can' => [
                'create' => $user->can('create', Property::class),
                'manage' => $user->can('manage', Property::class),
            ],
        ]);
    }

    public function store(PropertyRequest $request, SaveProperty $save): RedirectResponse
    {
        $property = $save->create($request->propertyData(), $request->user());

        $this->toast("{$property->reference} added. Add photos next.");

        return to_route('properties.show', $property);
    }

    public function show(Request $request, Property $property, PropertyMatcher $matcher): Response
    {
        Gate::authorize('view', $property);
        $user = $request->user();
        $property->load(['assignee', 'creator', 'owner', 'dealCustomer', 'cover']);
        $property->loadCount('images');

        return Inertia::render('properties/show', [
            'property' => PropertyPresenter::detail($property),
            'tasks' => TaskPresenter::forRecord($property, $request->user()),
            'documents' => DocumentPresenter::forRecord($property, $request->user()),
            'images' => $property->images()->get()->map(fn (PropertyImage $i): array => PropertyPresenter::image($i))->all(),
            'activities' => $property->activities()->with('user')->limit(100)->get()
                ->map(fn (PropertyActivity $a): array => PropertyPresenter::activity($a))->all(),
            'matches' => $matcher->forProperty($property, $user)->map(PropertyPresenter::customerMatch(...))->all(),
            'leads' => $property->leads()->visibleTo($user)->with(['assignee', 'campaign'])->latest()->limit(20)->get()
                ->map(fn (Lead $l): array => LeadPresenter::summary($l))->all(),
            'inquiries' => $property->inquiries()->visibleTo($user)->with(['assignee', 'property'])->latest('received_at')->limit(10)->get()
                ->map(fn (Inquiry $i): array => InquiryPresenter::summary($i))->all(),
            'team' => LeadPresenter::team($user),
            'owners' => self::ownerChoices($user),
            'customers' => self::customerChoices($user, $property),
            'options' => PropertyPresenter::options(),
            'maxPhotos' => StorePropertyImages::MAX_PER_PROPERTY,
            'can' => [
                'update' => $user->can('update', $property),
                'delete' => $user->can('delete', $property),
                'assign' => $user->can('manage', Property::class),
            ],
        ]);
    }

    public function update(PropertyRequest $request, Property $property, SaveProperty $save): RedirectResponse
    {
        $save->update($property, $request->propertyData(), $request->user());

        $this->toast('Listing updated.');

        return back();
    }

    public function destroy(Property $property): RedirectResponse
    {
        Gate::authorize('delete', $property);
        $property->delete();

        $this->toast("{$property->reference} deleted.");

        return to_route('properties.index');
    }

    /**
     * Customers who can take this listing: the ones in its own project,
     * buyers, investors and tenants first.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function customerChoices(User $user, Property $property): array
    {
        return array_values(Customer::query()
            ->visibleTo($user)
            ->where(function ($q) use ($property): void {
                // Only this listing's project (or the group-wide ones for a listing in no project).
                $property->project_id
                    ? $q->where('project_id', $property->project_id)
                    : $q->whereNull('project_id');
                $q->when($property->deal_customer_id, fn ($q2, $id) => $q2->orWhere('id', $id));
            })
            ->orderByRaw("case when type in ('buyer', 'investor', 'tenant') then 0 else 1 end")
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'mobile', 'type'])
            ->map(fn (Customer $c): array => ['value' => (string) $c->id, 'label' => "{$c->name}, {$c->mobile} ({$c->type->label()})"])
            ->all());
    }

    /**
     * Sellers and landlords first, then everyone else the user can see, to pick a listing's owner.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function ownerChoices(User $user): array
    {
        return array_values(Customer::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->orderByRaw("case when type in ('seller', 'landlord') then 0 else 1 end")
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'mobile', 'type'])
            ->map(fn (Customer $c): array => ['value' => (string) $c->id, 'label' => "{$c->name} ({$c->type->label()})"])
            ->all());
    }

    /**
     * @return array<string, string>
     */
    public static function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(PropertyStatus::class)],
            'listing' => ['nullable', Rule::enum(ListingType::class)],
            'category' => ['nullable', Rule::enum(PropertyCategory::class)],
            'type' => ['nullable', Rule::enum(PropertyType::class)],
            'bhk' => ['nullable', 'integer', 'min:1', 'max:5'],
            'city' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'string', 'max:20'],
            'max_price' => ['nullable', 'string', 'max:20'],
            'agent' => ['nullable', 'regex:/^(unassigned|\d+)$/'],
            'sort' => ['nullable', Rule::in(['latest', 'oldest', 'price_low', 'price_high', 'area', 'unit'])],
        ]);

        return array_filter($filters, fn ($v): bool => $v !== null && $v !== '');
    }

    /**
     * Filters as the query needs them: prices typed in rupees become paise.
     *
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    public static function queryFilters(array $filters): array
    {
        foreach (['min_price', 'max_price'] as $key) {
            if (isset($filters[$key])) {
                $rupees = IndianInput::rupees($filters[$key]);
                $filters[$key] = is_int($rupees) ? $rupees * 100 : null;
            }
        }

        return array_filter($filters, fn ($v): bool => $v !== null);
    }
}
