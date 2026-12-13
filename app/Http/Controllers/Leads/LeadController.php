<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\FindDuplicates;
use App\Actions\Leads\SaveLead;
use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\Module;
use App\Enums\PropertyCategory;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PriceLists\PriceListController;
use App\Http\Presenters\CallPresenter;
use App\Http\Presenters\DocumentPresenter;
use App\Http\Presenters\InquiryPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Http\Presenters\SiteVisitPresenter;
use App\Http\Presenters\TaskPresenter;
use App\Http\Requests\LeadRequest;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\PriceList;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Lead::class);
        $user = $request->user();
        $filters = self::validatedFilters($request);
        $timezone = CurrentCompany::timezone();

        $base = Lead::query()->visibleTo($user)->inProject(CurrentProject::id())->filter(Arr::except($filters, ['status', 'sort']), $timezone);

        $counts = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($n): int => (int) $n);

        $leads = (clone $base)
            ->when($filters['status'] ?? null, fn ($q, string $s) => $q->where('status', $s))
            ->with(['assignee', 'campaign'])
            ->sorted($filters['sort'] ?? null)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('leads/index', [
            'leads' => [
                'data' => array_map(LeadPresenter::summary(...), $leads->items()),
                'meta' => [
                    'currentPage' => $leads->currentPage(),
                    'lastPage' => $leads->lastPage(),
                    'perPage' => $leads->perPage(),
                    'total' => $leads->total(),
                    'from' => $leads->firstItem(),
                    'to' => $leads->lastItem(),
                ],
                'links' => ['prev' => $leads->previousPageUrl(), 'next' => $leads->nextPageUrl()],
            ],
            'counts' => (object) $counts->all(),
            'filters' => (object) $filters,
            'team' => LeadPresenter::team($user),
            'options' => LeadPresenter::options(),
            'propertyChoices' => PropertyPresenter::choices(),
            'can' => [
                'create' => $user->can('create', Lead::class),
                'manage' => $user->can('manage', Lead::class),
            ],
        ]);
    }

    public function store(LeadRequest $request, SaveLead $save): RedirectResponse
    {
        $lead = $save->create($request->leadData(), $request->user());
        $warning = FindDuplicates::warning($lead);

        $this->toast($warning === null ? 'Lead added.' : "Lead added. {$warning}", $warning === null ? 'success' : 'warning');

        return to_route('leads.show', $lead);
    }

    public function show(Request $request, Lead $lead): Response
    {
        Gate::authorize('view', $lead);
        $user = $request->user();
        $lead->load(['assignee', 'creator', 'customer', 'property', 'campaign']);

        $activities = $lead->activities()->with('user')->limit(100)->get()
            ->map(fn (LeadActivity $a): array => LeadPresenter::activity($a))
            ->all();

        return Inertia::render('leads/show', [
            'lead' => LeadPresenter::detail($lead),
            'tasks' => TaskPresenter::forRecord($lead, $request->user()),
            'siteVisits' => SiteVisitPresenter::forSubject($lead, $request->user()),
            'calls' => CallPresenter::forSubject($lead, $request->user()),
            'duplicates' => [
                'leads' => FindDuplicates::leads($lead)->map(fn (Lead $d): array => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'mobile' => $d->mobile,
                    'email' => $d->email,
                    'status' => ['value' => $d->status->value, 'label' => $d->status->label(), 'tone' => $d->status->tone()],
                    'assignee' => $d->assignee?->name,
                    'createdAt' => $d->created_at->toIso8601String(),
                    'canOpen' => $user->can('view', $d),
                    'canMerge' => $user->can('manage', Lead::class) && $user->can('update', $d),
                ])->values()->all(),
                'customers' => FindDuplicates::customers($lead)->map(fn (Customer $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'mobile' => $c->mobile,
                    'sameMobile' => $c->mobile === $lead->mobile || $c->alternate_mobile === $lead->mobile,
                    'canOpen' => $user->can('view', $c),
                ])->values()->all(),
            ],
            'documents' => DocumentPresenter::forRecord($lead, $request->user()),
            'priceLists' => $user->company?->hasModule(Module::Properties)
                ? PriceListController::visible($user)->where('is_active', true)->latest('id')->limit(20)->get()
                    ->map(fn (PriceList $l): array => PriceListController::present($l))->all()
                : [],
            'activities' => $activities,
            'inquiries' => $lead->inquiries()->visibleTo($user)->with(['assignee', 'property'])->latest('received_at')->limit(10)->get()
                ->map(fn (Inquiry $i): array => InquiryPresenter::summary($i))->all(),
            'team' => LeadPresenter::team($user),
            'options' => LeadPresenter::options(),
            'propertyChoices' => PropertyPresenter::choices(),
            'can' => [
                'update' => $user->can('update', $lead),
                'delete' => $user->can('delete', $lead),
                'assign' => $user->can('manage', Lead::class),
                'convert' => $user->can('update', $lead) && $user->can('create', Customer::class),
            ],
        ]);
    }

    public function update(LeadRequest $request, Lead $lead, SaveLead $save): RedirectResponse
    {
        $save->update($lead, $request->leadData(), $request->user());

        $this->toast('Lead updated.');

        return back();
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        Gate::authorize('delete', $lead);
        $lead->delete();

        $this->toast("{$lead->name} deleted.");

        return to_route('leads.index');
    }

    /**
     * @return array<string, string>
     */
    public static function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'source' => ['nullable', Rule::enum(LeadSource::class)],
            'category' => ['nullable', Rule::enum(PropertyCategory::class)],
            'rating' => ['nullable', Rule::in([...array_column(LeadRating::cases(), 'value'), 'none'])],
            'agent' => ['nullable', 'regex:/^(unassigned|\d+)$/'],
            'followup' => ['nullable', Rule::in(['overdue', 'today', 'upcoming', 'none'])],
            'dup' => ['nullable', Rule::in(['1'])],
            'campaign' => ['nullable', 'regex:/^(none|\d+)$/'],
            'sort' => ['nullable', Rule::in(['latest', 'oldest', 'followup', 'name', 'budget'])],
        ]);

        return array_filter($filters, fn ($v): bool => $v !== null && $v !== '');
    }
}
