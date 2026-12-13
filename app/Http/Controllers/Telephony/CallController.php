<?php

namespace App\Http\Controllers\Telephony;

use App\Actions\Telephony\CallService;
use App\Enums\CallDirection;
use App\Enums\CallStatus;
use App\Enums\CallStep;
use App\Http\Controllers\Controller;
use App\Http\Presenters\CallPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Jobs\Telephony\StoreCallRecording;
use App\Jobs\Telephony\SummarizeCall;
use App\Jobs\Telephony\TranscribeCall;
use App\Models\Call;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\TelephonySetting;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\RecordLookup;
use App\Telephony\TelephonyException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The call log: every call made and received through the group's telephony
 * account, with recordings, transcripts and summaries. Also click-to-call and
 * the check for incoming calls that drives the caller pop-up.
 */
class CallController extends Controller
{
    public const TABS = ['all', 'missed', 'inbound', 'outbound'];

    public const PERIODS = ['today', 'week', 'month', 'all'];

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $timezone = CurrentCompany::timezone();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(self::TABS)],
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'q' => ['nullable', 'string', 'max:100'],
            'agent' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'all';
        $period = $filters['period'] ?? 'week';

        $base = fn (): Builder => Call::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->when($filters['agent'] ?? null, fn (Builder $q, $id) => $q->where('user_id', (int) $id))
            ->when($filters['q'] ?? null, function (Builder $q, string $search): void {
                $digits = preg_replace('/\D/', '', $search) ?? '';
                $q->where(function (Builder $w) use ($search, $digits): void {
                    $w->whereHas('lead', fn (Builder $l) => $l->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$search}%"));

                    if (strlen($digits) >= 4) {
                        $w->orWhere('customer_number', 'like', "%{$digits}%");
                    }
                });
            });

        $since = match ($period) {
            'today' => now($timezone)->startOfDay()->utc(),
            'week' => now($timezone)->subDays(6)->startOfDay()->utc(),
            'month' => now($timezone)->subDays(29)->startOfDay()->utc(),
            default => null,
        };
        $inPeriod = fn (): Builder => $base()->when($since, fn (Builder $q, $from) => $q->where('started_at', '>=', $from));

        $counts = [
            'all' => $inPeriod()->count(),
            'missed' => $base()->missedNotReturned()->count(),
            'inbound' => $inPeriod()->where('direction', CallDirection::Inbound)->count(),
            'outbound' => $inPeriod()->where('direction', CallDirection::Outbound)->count(),
        ];

        $page = ($tab === 'missed' ? $base()->missedNotReturned() : $inPeriod())
            ->when(in_array($tab, ['inbound', 'outbound'], true), fn (Builder $q) => $q->where('direction', $tab))
            ->with(['agent', 'lead', 'customer', 'campaign'])
            ->latest('started_at')
            ->paginate(30)
            ->withQueryString();

        $answered = $inPeriod()->where('status', CallStatus::Completed);

        return Inertia::render('calls/index', [
            'calls' => [
                'data' => array_map(fn (Call $c): array => CallPresenter::summary($c, $user), $page->items()),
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
            'counts' => $counts,
            'stats' => [
                'calls' => $counts['all'],
                'answered' => (clone $answered)->count(),
                'talkSeconds' => (int) (clone $answered)->sum('talk_seconds'),
                'missedWaiting' => $counts['missed'],
            ],
            'team' => $user->canManageLeads() ? $this->teamTable($inPeriod()) : [],
            'filters' => [
                'tab' => $tab,
                'period' => $period,
                'q' => $filters['q'] ?? '',
                'agent' => isset($filters['agent']) ? (string) $filters['agent'] : '',
            ],
            'people' => LeadPresenter::team($user),
            'setup' => $this->setupState($user),
            'can' => ['manage' => $user->canManageLeads()],
        ]);
    }

    /** Click-to-call from a lead or customer. */
    public function store(Request $request, CallService $calls): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'subject_type' => ['required', Rule::in(['lead', 'customer'])],
            'subject_id' => ['required', 'integer'],
            'number' => ['nullable', Rule::in(['mobile', 'alternate'])],
        ]);

        $subject = $data['subject_type'] === 'lead'
            ? Lead::query()->find((int) $data['subject_id'])
            : Customer::query()->find((int) $data['subject_id']);

        if ($subject === null || ! $user->can('update', $subject)) {
            throw ValidationException::withMessages(['subject_id' => 'You can only call your own leads and customers.']);
        }

        $number = ($data['number'] ?? 'mobile') === 'alternate' && $subject instanceof Customer && $subject->alternate_mobile
            ? $subject->alternate_mobile
            : $subject->mobile;

        try {
            $calls->place(TelephonySetting::forCompany((int) $user->company_id), $user, $subject, $number);
        } catch (TelephonyException $e) {
            $this->toast($e->getMessage(), 'error');

            return back();
        }

        $this->toast("Calling your phone now. Pick up to be connected to {$subject->name}.");

        return back();
    }

    /** Your remarks on a call. */
    public function update(Request $request, Call $call, CallService $calls): RedirectResponse
    {
        Gate::authorize('update', $call);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);

        $calls->saveNotes($call, $data['notes'] ?? null);
        $this->toast('Call notes saved.');

        return back();
    }

    /** Try a recording, transcript or summary again after it failed. */
    public function retry(Call $call): RedirectResponse
    {
        Gate::authorize('view', $call);
        abort_unless(request()->user()?->canManageLeads() && CallPresenter::canRetry($call), 403);

        match (true) {
            $call->recording_status === CallStep::Failed => StoreCallRecording::dispatch($call->id),
            $call->transcript_status === CallStep::Failed => TranscribeCall::dispatch($call->id),
            default => SummarizeCall::dispatch($call->id),
        };

        $call->forceFill([
            'processing_error' => null,
            'recording_status' => $call->recording_status === CallStep::Failed ? CallStep::Pending : $call->recording_status,
            'transcript_status' => $call->transcript_status === CallStep::Failed ? CallStep::Pending : $call->transcript_status,
        ])->save();
        $this->toast('Trying again. This can take a few minutes.');

        return back();
    }

    /** Play a recording, for people who may see the call. Supports seeking. */
    public function recording(Call $call): BinaryFileResponse
    {
        Gate::authorize('view', $call);
        $disk = Storage::disk(StoreCallRecording::DISK);
        abort_unless($call->hasRecording() && $disk->exists((string) $call->recording_path), 404);

        return response()->file($disk->path((string) $call->recording_path), [
            // Exotel sends MP3; demo recordings are WAV.
            'Content-Type' => str_ends_with((string) $call->recording_path, '.wav') ? 'audio/wav' : 'audio/mpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Incoming calls ringing or in progress now, for the caller pop-up: calls
     * from people this user looks after, or, for managers, from anyone nobody
     * looks after yet.
     */
    public function live(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $calls = Call::query()
            ->where('direction', CallDirection::Inbound)
            ->whereIn('status', CallStatus::live())
            ->where('started_at', '>=', now()->subMinutes(5))
            ->withinProjectsOf($user)
            ->with(['lead', 'customer'])
            ->latest('started_at')
            ->limit(5)
            ->get()
            ->filter(function (Call $c) use ($user): bool {
                $owner = $c->customer->assigned_to ?? $c->lead?->assigned_to;

                return $c->user_id === $user->id || $owner === $user->id || ($owner === null && $user->canManageLeads());
            });

        return response()->json(['calls' => array_values($calls->map(fn (Call $c): array => [
            'id' => $c->id,
            'number' => $c->customer_number,
            'startedAt' => $c->started_at->toIso8601String(),
            'subject' => RecordLookup::describe($c->subject()),
        ])->all())]);
    }

    /**
     * Calls per person in the period, busiest first.
     *
     * @param  Builder<Call>  $calls
     * @return list<array<string, mixed>>
     */
    private function teamTable(Builder $calls): array
    {
        $rows = $calls->toBase()
            ->whereNotNull('user_id')
            ->selectRaw('user_id, count(*) as calls')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as answered', [CallStatus::Completed->value])
            ->selectRaw('sum(case when direction = ? then 1 else 0 end) as outgoing', [CallDirection::Outbound->value])
            ->selectRaw('coalesce(sum(talk_seconds), 0) as talk')
            ->groupBy('user_id')
            ->orderByDesc('calls')
            ->get();

        $people = User::query()->whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');

        return array_values($rows->filter(fn (object $r): bool => $people->has($r->user_id))->map(fn (object $r): array => [
            'agent' => LeadPresenter::agent($people[$r->user_id]),
            'calls' => (int) $r->calls,
            'answered' => (int) $r->answered,
            'outgoing' => (int) $r->outgoing,
            'talkSeconds' => (int) $r->talk,
        ])->all());
    }

    /**
     * What still needs doing before calls work, so the page can say so.
     *
     * @return array{ready: bool, hasPhone: bool, canConfigure: bool}
     */
    private function setupState(User $user): array
    {
        return [
            'ready' => TelephonySetting::forCompany((int) $user->company_id)->isReady(),
            'hasPhone' => $user->phone !== null,
            'canConfigure' => $user->canManageTeam(),
        ];
    }
}
