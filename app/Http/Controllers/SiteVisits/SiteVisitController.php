<?php

namespace App\Http\Controllers\SiteVisits;

use App\Actions\SiteVisits\SiteVisitService;
use App\Enums\SiteVisitStatus;
use App\Enums\VisitInterest;
use App\Http\Controllers\Controller;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\SiteVisitPresenter;
use App\Http\Requests\SiteVisitRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\SiteVisit;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\RecordLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Site visits: who is coming to see which project or unit, who takes them,
 * and what they thought.
 */
class SiteVisitController extends Controller
{
    public const TABS = ['to_update', 'today', 'upcoming', 'done', 'missed'];

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $timezone = CurrentCompany::timezone();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(self::TABS)],
            'q' => ['nullable', 'string', 'max:100'],
            'assignee' => ['nullable', 'string', 'max:20'],
            'interest' => ['nullable', Rule::enum(VisitInterest::class)],
        ]);

        $base = fn (): Builder => $this->filtered($user, $filters);
        $counts = collect(self::TABS)->mapWithKeys(fn (string $tab): array => [$tab => $base()->tab($tab, $timezone)->count()]);
        $tab = $filters['tab'] ?? ($counts['today'] > 0 || $counts['to_update'] === 0 ? 'today' : 'to_update');
        $past = in_array($tab, ['done', 'missed'], true);

        $page = $base()
            ->tab($tab, $timezone)
            ->with(['lead', 'customer', 'property', 'assignee', 'completer'])
            ->when($past, fn (Builder $q) => $q->latest('scheduled_at'), fn (Builder $q) => $q->orderBy('scheduled_at'))
            ->paginate(50)
            ->withQueryString();

        $monthStart = now($timezone)->startOfMonth()->utc();

        return Inertia::render('site-visits/index', [
            'visits' => [
                'data' => array_map(SiteVisitPresenter::summary(...), $page->items()),
                'meta' => [
                    'currentPage' => $page->currentPage(),
                    'lastPage' => $page->lastPage(),
                    'perPage' => $page->perPage(),
                    'total' => $page->total(),
                    'from' => $page->firstItem(),
                    'to' => $page->lastItem(),
                ],
                'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            ],
            'counts' => $counts->all(),
            'month' => [
                'visited' => $base()->where('status', SiteVisitStatus::Done)->where('completed_at', '>=', $monthStart)->count(),
                'hot' => $base()->where('status', SiteVisitStatus::Done)->where('completed_at', '>=', $monthStart)->where('interest', VisitInterest::Hot)->count(),
                'noShow' => $base()->where('status', SiteVisitStatus::NoShow)->where('completed_at', '>=', $monthStart)->count(),
            ],
            'filters' => [
                'tab' => $tab,
                'q' => $filters['q'] ?? '',
                'assignee' => $filters['assignee'] ?? '',
                'interest' => $filters['interest'] ?? '',
            ],
            'team' => LeadPresenter::team($user),
            'options' => SiteVisitPresenter::options(),
            'can' => ['manage' => $user->canManageLeads()],
            'me' => $user->id,
        ]);
    }

    /** Who is visiting: leads and customers this person can see. */
    public function lookup(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['results' => RecordLookup::search($user, (string) $request->query('q', ''), ['customer', 'lead'])]);
    }

    /** Which listing they will see. */
    public function properties(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['results' => RecordLookup::search($user, (string) $request->query('q', ''), ['property'])]);
    }

    public function store(SiteVisitRequest $request, SiteVisitService $visits): RedirectResponse
    {
        $data = $request->validated();
        $subject = match ($data['subject_type']) {
            'lead' => Lead::query()->find((int) $data['subject_id']),
            'customer' => Customer::query()->find((int) $data['subject_id']),
            default => null,
        };

        if ($subject === null || ! $request->user()->can('update', $subject)) {
            throw ValidationException::withMessages(['subject_id' => 'Choose someone from your own leads or customers.']);
        }

        $visits->schedule($subject, $request->scheduledAt(), $request->user(), $request->details());
        $this->toast("Site visit for {$subject->name} scheduled.");

        return back();
    }

    public function update(SiteVisitRequest $request, SiteVisit $siteVisit, SiteVisitService $visits): RedirectResponse
    {
        try {
            $visits->reschedule($siteVisit, $request->scheduledAt(), $request->user(), $request->details());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['scheduled_at' => $e->getMessage()]);
        }

        $this->toast('Site visit saved.');

        return back();
    }

    public function complete(Request $request, SiteVisit $siteVisit, SiteVisitService $visits): RedirectResponse
    {
        Gate::authorize('update', $siteVisit);

        $data = $request->validate([
            'interest' => ['required', Rule::enum(VisitInterest::class)],
            'feedback' => ['nullable', 'string', 'max:2000'],
            'plan_follow_up' => ['nullable', 'boolean'],
        ], ['interest.required' => 'Choose how interested they were.']);

        try {
            $visits->complete(
                $siteVisit,
                $request->user(),
                VisitInterest::from($data['interest']),
                $data['feedback'] ?? null,
                (bool) ($data['plan_follow_up'] ?? true),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['interest' => $e->getMessage()]);
        }

        $this->toast('Visit recorded.');

        return back();
    }

    public function close(Request $request, SiteVisit $siteVisit, SiteVisitService $visits): RedirectResponse
    {
        Gate::authorize('update', $siteVisit);

        $data = $request->validate([
            'status' => ['required', Rule::in([SiteVisitStatus::NoShow->value, SiteVisitStatus::Cancelled->value])],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $visits->close($siteVisit, $request->user(), SiteVisitStatus::from($data['status']), $data['reason'] ?? null);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }

        $this->toast($data['status'] === SiteVisitStatus::NoShow->value ? 'Marked as did not come.' : 'Site visit cancelled.');

        return back();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<SiteVisit>
     */
    private function filtered(User $user, array $filters): Builder
    {
        return SiteVisit::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->withLiveSubject()
            ->when($filters['interest'] ?? null, fn (Builder $q, string $interest) => $q->where('interest', $interest))
            ->when($filters['assignee'] ?? null, function (Builder $q, string $assignee) use ($user): void {
                match ($assignee) {
                    'me' => $q->where('assigned_to', $user->id),
                    default => $q->where('assigned_to', (int) $assignee),
                };
            })
            ->when($filters['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $digits = preg_replace('/\D/', '', $term);
                $match = function (Builder $s) use ($like, $digits): void {
                    $s->where('name', 'like', $like);

                    if (strlen((string) $digits) >= 4) {
                        $s->orWhere('mobile', 'like', '%'.$digits.'%');
                    }
                };

                $q->where(fn (Builder $w) => $w->whereHas('lead', $match)->orWhereHas('customer', $match)
                    ->orWhereHas('property', fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('reference', 'like', $like))
                    ->orWhere('notes', 'like', $like));
            });
    }
}
