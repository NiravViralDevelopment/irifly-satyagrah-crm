<?php

namespace App\Http\Controllers\Inquiries;

use App\Actions\Inquiries\RecordInquiry;
use App\Actions\Inquiries\SaveInquiry;
use App\Actions\Properties\PropertyMatcher;
use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Enums\RequirementIntent;
use App\Http\Controllers\Controller;
use App\Http\Presenters\FollowUpPresenter;
use App\Http\Presenters\InquiryPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Http\Requests\InquiryRequest;
use App\Models\Inquiry;
use App\Models\InquiryActivity;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inquiry management (module 5).
 */
class InquiryController extends Controller
{
    public const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Inquiry::class);
        $user = $request->user();
        $filters = self::validatedFilters($request);

        $base = Inquiry::query()->visibleTo($user)->inProject(CurrentProject::id())->filter(Arr::except($filters, ['status']));

        $counts = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($n): int => (int) $n);

        $inquiries = (clone $base)
            ->when($filters['status'] ?? null, fn ($q, string $s) => $s === 'open'
                ? $q->whereIn('status', [InquiryStatus::New, InquiryStatus::InProgress])
                : $q->where('status', $s))
            ->with(['assignee', 'property'])
            // Waiting for a reply first, oldest first; then the newest of the rest.
            ->orderByRaw('case when status = ? then 0 else 1 end', [InquiryStatus::New->value])
            ->orderByRaw('case when status = ? then received_at end asc', [InquiryStatus::New->value])
            ->latest('received_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $recent = Inquiry::query()->visibleTo($user)->inProject(CurrentProject::id())
            ->where('received_at', '>=', now()->subDays(30))
            ->whereNotNull('responded_at')
            ->limit(2000)
            ->get(['received_at', 'responded_at']);

        $oldestWaiting = Inquiry::query()->visibleTo($user)->inProject(CurrentProject::id())->where('status', InquiryStatus::New)->min('received_at');

        return Inertia::render('inquiries/index', [
            'inquiries' => [
                'data' => array_map(InquiryPresenter::summary(...), $inquiries->items()),
                'meta' => [
                    'currentPage' => $inquiries->currentPage(),
                    'lastPage' => $inquiries->lastPage(),
                    'perPage' => $inquiries->perPage(),
                    'total' => $inquiries->total(),
                    'from' => $inquiries->firstItem(),
                    'to' => $inquiries->lastItem(),
                ],
                'links' => ['prev' => $inquiries->previousPageUrl(), 'next' => $inquiries->nextPageUrl()],
            ],
            'counts' => (object) $counts->all(),
            'summary' => [
                'waiting' => (int) ($counts[InquiryStatus::New->value] ?? 0),
                'oldestWaitingAt' => $oldestWaiting ? Carbon::parse($oldestWaiting)->toIso8601String() : null,
                'averageReplySeconds' => InquiryPresenter::averageReplySeconds($recent),
                'repliedLast30Days' => $recent->count(),
            ],
            'filters' => (object) $filters,
            'team' => LeadPresenter::team($user),
            'propertyChoices' => PropertyPresenter::choices(),
            'options' => InquiryPresenter::options(),
            'can' => [
                'create' => $user->can('create', Inquiry::class),
                'manage' => $user->can('manage', Inquiry::class),
            ],
        ]);
    }

    public function store(InquiryRequest $request, RecordInquiry $record): RedirectResponse
    {
        ['inquiry' => $inquiry, 'lead_created' => $leadCreated] = $record->handle($request->inquiryData(), $request->user());

        $this->toast($leadCreated
            ? "{$inquiry->reference} recorded. {$inquiry->name} is new, so a lead was created."
            : "{$inquiry->reference} recorded and linked to {$inquiry->name}'s records.");

        return to_route('inquiries.show', $inquiry);
    }

    public function show(Request $request, Inquiry $inquiry, PropertyMatcher $matcher): Response
    {
        Gate::authorize('view', $inquiry);
        $user = $request->user();
        $inquiry->load(['assignee', 'creator', 'property.cover', 'lead', 'customer']);
        $wish = $inquiry->asRequirement();

        return Inertia::render('inquiries/show', [
            'inquiry' => InquiryPresenter::detail($inquiry),
            'followUps' => FollowUpPresenter::forSubject($inquiry, $request->user()),
            'listing' => $inquiry->property ? PropertyPresenter::summary($inquiry->property) : null,
            'matches' => $wish === null || $wish->intent->isOffering()
                ? []
                : $matcher->forRequirement($wish, 7)
                    // The listing they asked about is shown above, not as a suggestion.
                    ->reject(fn (array $m): bool => $m['property']->id === $inquiry->property_id)
                    ->take(6)
                    ->values()
                    ->map(fn (array $m): array => [...PropertyPresenter::summary($m['property']), 'reasons' => $m['reasons']])
                    ->all(),
            'activities' => $inquiry->activities()->with('user')->limit(100)->get()
                ->map(fn (InquiryActivity $a): array => InquiryPresenter::activity($a))->all(),
            'others' => Inquiry::query()->visibleTo($user)
                ->where('mobile', $inquiry->mobile)->whereKeyNot($inquiry->id)
                ->with(['assignee', 'property'])->latest('received_at')->limit(10)->get()
                ->map(fn (Inquiry $i): array => InquiryPresenter::summary($i))->all(),
            'team' => LeadPresenter::team($user),
            'propertyChoices' => PropertyPresenter::choices(),
            'options' => InquiryPresenter::options(),
            'can' => [
                'update' => $user->can('update', $inquiry),
                'delete' => $user->can('delete', $inquiry),
                'assign' => $user->can('manage', Inquiry::class),
                'viewLead' => $inquiry->lead !== null && $user->can('view', $inquiry->lead),
                'viewCustomer' => $inquiry->customer !== null && $user->can('view', $inquiry->customer),
                'saveRequirement' => $inquiry->customer !== null && $inquiry->intent !== null && $user->can('update', $inquiry->customer),
            ],
        ]);
    }

    public function update(InquiryRequest $request, Inquiry $inquiry, SaveInquiry $save): RedirectResponse
    {
        $save->update($inquiry, $request->inquiryData(), $request->user());

        $this->toast('Inquiry updated.');

        return back();
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        Gate::authorize('delete', $inquiry);
        $inquiry->delete();

        $this->toast("{$inquiry->reference} deleted.");

        return to_route('inquiries.index');
    }

    /**
     * @return array<string, string>
     */
    public static function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['open', ...array_column(InquiryStatus::cases(), 'value')])],
            'channel' => ['nullable', Rule::enum(LeadSource::class)],
            'intent' => ['nullable', Rule::enum(RequirementIntent::class)],
            'property' => ['nullable', 'integer'],
            'agent' => ['nullable', 'regex:/^(unassigned|\d+)$/'],
        ]);

        return array_filter($filters, fn ($v): bool => $v !== null && $v !== '');
    }
}
