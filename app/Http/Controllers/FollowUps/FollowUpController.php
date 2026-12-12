<?php

namespace App\Http\Controllers\FollowUps;

use App\Actions\FollowUps\FollowUpService;
use App\Enums\FollowUpOutcome;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Http\Controllers\Controller;
use App\Http\Presenters\FollowUpPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Requests\FollowUpRequest;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\IndianInput;
use App\Support\RecordLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Module 6: every follow-up with leads, customers and inquiries in one place,
 * by overdue, today, upcoming and done.
 */
class FollowUpController extends Controller
{
    public const TABS = ['overdue', 'today', 'upcoming', 'done'];

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $timezone = CurrentCompany::timezone();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(self::TABS)],
            'q' => ['nullable', 'string', 'max:100'],
            'assignee' => ['nullable', 'string', 'max:20'],
            'type' => ['nullable', Rule::enum(FollowUpType::class)],
        ]);

        $base = fn (): Builder => $this->filtered($user, $filters);
        $counts = collect(self::TABS)->mapWithKeys(fn (string $tab): array => [$tab => $base()->tab($tab, $timezone)->count()]);
        $tab = $filters['tab'] ?? ($counts['overdue'] > 0 ? 'overdue' : 'today');

        $page = $base()
            ->tab($tab, $timezone)
            ->with(['lead', 'customer', 'inquiry', 'assignee', 'completer'])
            ->when($tab === 'done', fn (Builder $q) => $q->latest('completed_at'), fn (Builder $q) => $q->orderBy('due_at'))
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('follow-ups/index', [
            'followUps' => [
                'data' => array_map(FollowUpPresenter::summary(...), $page->items()),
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
            'filters' => ['tab' => $tab, 'q' => $filters['q'] ?? '', 'assignee' => $filters['assignee'] ?? '', 'type' => $filters['type'] ?? ''],
            'team' => LeadPresenter::team($user),
            'options' => FollowUpPresenter::options(),
            'can' => ['manage' => $user->canManageLeads()],
            'me' => $user->id,
        ]);
    }

    /** People to follow up with, for the "Add follow-up" search: leads and customers this person can see. */
    public function lookup(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['results' => RecordLookup::search($user, (string) $request->query('q', ''), ['customer', 'lead'])]);
    }

    public function store(FollowUpRequest $request, FollowUpService $followUps): RedirectResponse
    {
        $data = $request->validated();
        $subject = match ($data['subject_type']) {
            'lead' => Lead::query()->find((int) $data['subject_id']),
            'customer' => Customer::query()->find((int) $data['subject_id']),
            'inquiry' => Inquiry::query()->find((int) $data['subject_id']),
            default => null,
        };

        if ($subject === null || ! $request->user()->can('update', $subject)) {
            throw ValidationException::withMessages(['subject_id' => 'Choose someone from your own leads, customers or inquiries.']);
        }

        $followUps->schedule($subject, $request->dueAt(), $request->user(), [
            'type' => $data['type'],
            'notes' => $data['notes'] ?? null,
            'assigned_to' => isset($data['assigned_to']) ? (int) $data['assigned_to'] : null,
        ]);

        $this->toast("Follow-up with {$subject->name} scheduled.");

        return back();
    }

    public function update(FollowUpRequest $request, FollowUp $followUp, FollowUpService $followUps): RedirectResponse
    {
        $data = $request->validated();

        try {
            $followUps->reschedule($followUp, $request->dueAt(), $request->user(), [
                'type' => $data['type'],
                'notes' => $data['notes'] ?? null,
                'assigned_to' => isset($data['assigned_to']) ? (int) $data['assigned_to'] : null,
            ]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['due_at' => $e->getMessage()]);
        }

        $this->toast('Follow-up saved.');

        return back();
    }

    public function complete(Request $request, FollowUp $followUp, FollowUpService $followUps): RedirectResponse
    {
        Gate::authorize('update', $followUp);

        if ($request->filled('next_due_at')) {
            $request->merge(['next_due_at' => IndianInput::localDateTime((string) $request->input('next_due_at'), CurrentCompany::timezone())]);
        }

        $data = $request->validate([
            'outcome' => ['nullable', Rule::enum(FollowUpOutcome::class)],
            'result' => ['nullable', 'string', 'max:2000'],
            'next_due_at' => ['nullable', 'date'],
            'next_type' => ['nullable', Rule::enum(FollowUpType::class)],
        ], ['next_due_at.date' => 'Choose a date and time for the next follow-up.']);

        try {
            $followUps->complete(
                $followUp,
                $request->user(),
                FollowUpOutcome::tryFrom((string) ($data['outcome'] ?? '')),
                $data['result'] ?? null,
                isset($data['next_due_at']) ? Carbon::parse($data['next_due_at']) : null,
                $data['next_type'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['outcome' => $e->getMessage()]);
        }

        $this->toast(isset($data['next_due_at']) ? 'Done. Next follow-up scheduled.' : 'Follow-up done.');

        return back();
    }

    public function destroy(FollowUp $followUp, FollowUpService $followUps): RedirectResponse
    {
        Gate::authorize('update', $followUp);

        try {
            $followUps->cancel($followUp);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['follow_up' => $e->getMessage()]);
        }

        $this->toast('Follow-up cancelled.');

        return back();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<FollowUp>
     */
    private function filtered(User $user, array $filters): Builder
    {
        return FollowUp::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->withLiveSubject()
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['assignee'] ?? null, function (Builder $q, string $assignee) use ($user): void {
                match ($assignee) {
                    'me' => $q->where('assigned_to', $user->id),
                    'none' => $q->whereNull('assigned_to'),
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

                $q->where(fn (Builder $w) => $w->whereHas('lead', $match)->orWhereHas('customer', $match)->orWhereHas('inquiry', $match)
                    ->orWhere('notes', 'like', $like));
            });
    }

    /** For the badge in the menu: my follow-ups due today or overdue. */
    public static function dueCount(User $user): int
    {
        return FollowUp::query()
            ->where('assigned_to', $user->id)
            ->where('status', FollowUpStatus::Pending)
            ->where('due_at', '<=', now(CurrentCompany::timezone())->endOfDay()->utc())
            ->withinProjectsOf($user)
            ->inProject(CurrentProject::id())
            ->withLiveSubject()
            ->count();
    }
}
