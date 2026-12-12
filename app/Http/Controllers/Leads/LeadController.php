<?php

namespace App\Http\Controllers\Leads;

use App\Http\Presenters\DocumentPresenter;
use App\Http\Presenters\SiteVisitPresenter;
use App\Actions\Leads\SaveLead;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Http\Controllers\Controller;
use App\Http\Presenters\InquiryPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Http\Requests\LeadRequest;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use App\Support\CurrentProject;
use App\Http\Presenters\TaskPresenter;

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
            ->with('assignee')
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

        $this->toast('Lead added.');

        return to_route('leads.show', $lead);
    }

    public function show(Request $request, Lead $lead): Response
    {
        Gate::authorize('view', $lead);
        $user = $request->user();
        $lead->load(['assignee', 'creator', 'customer', 'property']);

        $activities = $lead->activities()->with('user')->limit(100)->get()
            ->map(fn (LeadActivity $a): array => LeadPresenter::activity($a))
            ->all();

        return Inertia::render('leads/show', [
            'lead' => LeadPresenter::detail($lead),
            'tasks' => TaskPresenter::forRecord($lead, $request->user()),
            'siteVisits' => SiteVisitPresenter::forSubject($lead, $request->user()),
            'documents' => DocumentPresenter::forRecord($lead, $request->user()),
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
            'agent' => ['nullable', 'regex:/^(unassigned|\d+)$/'],
            'followup' => ['nullable', Rule::in(['overdue', 'today', 'upcoming', 'none'])],
            'sort' => ['nullable', Rule::in(['latest', 'oldest', 'followup', 'name', 'budget'])],
        ]);

        return array_filter($filters, fn ($v): bool => $v !== null && $v !== '');
    }
}
