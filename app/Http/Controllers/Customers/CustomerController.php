<?php

namespace App\Http\Controllers\Customers;

use App\Actions\Customers\SaveCustomer;
use App\Actions\Properties\PropertyMatcher;
use App\Enums\CustomerType;
use App\Enums\LeadSource;
use App\Enums\RequirementStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\CallPresenter;
use App\Http\Presenters\CustomerPresenter;
use App\Http\Presenters\DocumentPresenter;
use App\Http\Presenters\FollowUpPresenter;
use App\Http\Presenters\InquiryPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Http\Presenters\SiteVisitPresenter;
use App\Http\Presenters\TaskPresenter;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\CustomerRequirement;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Customer management (module 3): buyer, seller, investor, tenant and landlord profiles.
 */
class CustomerController extends Controller
{
    public const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Customer::class);
        $user = $request->user();
        $filters = self::validatedFilters($request);

        $base = Customer::query()->visibleTo($user)->inProject(CurrentProject::id())->filter(Arr::except($filters, ['type', 'sort']));

        $counts = (clone $base)->toBase()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($n): int => (int) $n);

        $customers = (clone $base)
            ->when($filters['type'] ?? null, fn ($q, string $t) => $q->where('type', $t))
            ->with([
                'assignee',
                'requirements' => fn ($q) => $q->where('status', RequirementStatus::Active)->latest()->latest('id'),
            ])
            ->withCount(['requirements as active_requirements_count' => fn ($q) => $q->where('status', RequirementStatus::Active)])
            ->sorted($filters['sort'] ?? null)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $cities = Customer::query()->visibleTo($user)->inProject(CurrentProject::id())
            ->whereNotNull('city')->where('city', '!=', '')
            ->distinct()->orderBy('city')->limit(100)->pluck('city')->all();

        return Inertia::render('customers/index', [
            'customers' => [
                'data' => array_map(CustomerPresenter::summary(...), $customers->items()),
                'meta' => [
                    'currentPage' => $customers->currentPage(),
                    'lastPage' => $customers->lastPage(),
                    'perPage' => $customers->perPage(),
                    'total' => $customers->total(),
                    'from' => $customers->firstItem(),
                    'to' => $customers->lastItem(),
                ],
                'links' => ['prev' => $customers->previousPageUrl(), 'next' => $customers->nextPageUrl()],
            ],
            'counts' => (object) $counts->all(),
            'filters' => (object) $filters,
            'cities' => $cities,
            'team' => LeadPresenter::team($user),
            'options' => CustomerPresenter::options(),
            'can' => [
                'create' => $user->can('create', Customer::class),
                'manage' => $user->can('manage', Customer::class),
            ],
        ]);
    }

    public function store(CustomerRequest $request, SaveCustomer $save): RedirectResponse
    {
        $customer = $save->create($request->customerData(), $request->user(), requirement: $request->requirementData());

        $this->toast('Customer added.');

        return to_route('customers.show', $customer);
    }

    public function show(Request $request, Customer $customer, PropertyMatcher $matcher): Response
    {
        Gate::authorize('view', $customer);
        $user = $request->user();
        $customer->load(['assignee', 'creator']);

        $requirements = $customer->requirements()
            ->orderByRaw('status = ? desc', [RequirementStatus::Active->value])
            ->latest()->latest('id')
            ->get();

        // Listings that fit each open requirement to buy or rent.
        $matches = $requirements
            ->filter(fn (CustomerRequirement $r): bool => $r->status === RequirementStatus::Active && ! $r->intent->isOffering())
            ->mapWithKeys(fn (CustomerRequirement $r): array => [
                $r->id => $matcher->forRequirement($r)
                    ->map(fn (array $m): array => [...PropertyPresenter::summary($m['property']), 'reasons' => $m['reasons']])
                    ->all(),
            ]);

        return Inertia::render('customers/show', [
            'customer' => CustomerPresenter::detail($customer),
            'followUps' => FollowUpPresenter::forSubject($customer, $request->user()),
            'tasks' => TaskPresenter::forRecord($customer, $request->user()),
            'siteVisits' => SiteVisitPresenter::forSubject($customer, $request->user()),
            'calls' => CallPresenter::forSubject($customer, $request->user()),
            'documents' => DocumentPresenter::forRecord($customer, $request->user()),
            'matches' => (object) $matches->all(),
            'properties' => $customer->properties()->with('cover')->latest()->limit(20)->get()
                ->map(fn (Property $p): array => PropertyPresenter::summary($p))->all(),
            'deals' => $customer->deals()->with(['cover', 'dealCustomer'])->latest('deal_at')->limit(20)->get()
                ->map(fn (Property $p): array => PropertyPresenter::summary($p))->all(),
            'requirements' => $requirements->map(fn (CustomerRequirement $r): array => CustomerPresenter::requirement($r))->all(),
            'activities' => $customer->activities()->with('user')->limit(100)->get()
                ->map(fn (CustomerActivity $a): array => CustomerPresenter::activity($a))->all(),
            'leads' => $customer->leads()->visibleTo($user)->latest()->limit(20)->get()
                ->map(fn (Lead $l): array => CustomerPresenter::linkedLead($l))->all(),
            'inquiries' => $customer->inquiries()->visibleTo($user)->with(['assignee', 'property'])->latest('received_at')->limit(10)->get()
                ->map(fn (Inquiry $i): array => InquiryPresenter::summary($i))->all(),
            'team' => LeadPresenter::team($user),
            'options' => CustomerPresenter::options(),
            'can' => [
                'update' => $user->can('update', $customer),
                'delete' => $user->can('delete', $customer),
                'assign' => $user->can('manage', Customer::class),
            ],
        ]);
    }

    public function update(CustomerRequest $request, Customer $customer, SaveCustomer $save): RedirectResponse
    {
        $save->update($customer, $request->customerData(), $request->user());

        $this->toast('Customer updated.');

        return back();
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);
        $customer->delete();

        $this->toast("{$customer->name} deleted.");

        return to_route('customers.index');
    }

    /**
     * @return array<string, string>
     */
    public static function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(CustomerType::class)],
            'source' => ['nullable', Rule::enum(LeadSource::class)],
            'city' => ['nullable', 'string', 'max:100'],
            'agent' => ['nullable', 'regex:/^(unassigned|\d+)$/'],
            'requirement' => ['nullable', Rule::in(['active', 'none'])],
            'sort' => ['nullable', Rule::in(['latest', 'oldest', 'name', 'contacted'])],
        ]);

        return array_filter($filters, fn ($v): bool => $v !== null && $v !== '');
    }
}
