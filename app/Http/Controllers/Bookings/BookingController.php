<?php

namespace App\Http\Controllers\Bookings;

use App\Actions\Bookings\SaveBooking;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\BookingPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\IndianInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Sales and bookings (module 9): a unit, a customer, the money agreed, and the
 * steps from token to registry.
 */
class BookingController extends Controller
{
    public const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);
        $user = $request->user();
        $filters = self::validatedFilters($request);

        $base = Booking::query()->visibleTo($user)->inProject(CurrentProject::id());

        $counts = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($n): int => (int) $n);

        $filtered = (clone $base)->filter($filters);

        $bookings = (clone $filtered)
            ->with(['property', 'customer', 'assignee'])
            ->latest('booked_on')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $live = (clone $base)->live();

        return Inertia::render('bookings/index', [
            'bookings' => [
                'data' => array_map(BookingPresenter::summary(...), $bookings->items()),
                'meta' => [
                    'currentPage' => $bookings->currentPage(),
                    'lastPage' => $bookings->lastPage(),
                    'perPage' => $bookings->perPage(),
                    'total' => $bookings->total(),
                    'from' => $bookings->firstItem(),
                    'to' => $bookings->lastItem(),
                ],
                'links' => ['prev' => $bookings->previousPageUrl(), 'next' => $bookings->nextPageUrl()],
            ],
            'counts' => (object) $counts->all(),
            'summary' => [
                'liveCount' => (clone $live)->count(),
                'liveValue' => (int) (clone $live)->sum('net_value'),
                'tokenCollected' => (int) (clone $live)->sum('token_amount'),
                'registered' => (clone $base)->where('status', BookingStatus::Registered)->count(),
            ],
            'filters' => (object) $filters,
            'team' => LeadPresenter::team($user),
            'units' => self::unitChoices($user, null),
            'customers' => self::customerChoices($user),
            'options' => BookingPresenter::options(),
            'can' => [
                'create' => $user->can('create', Booking::class),
                'manage' => $user->can('manage', Booking::class),
            ],
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        Gate::authorize('view', $booking);
        $user = $request->user();
        $booking->load(['property', 'customer', 'assignee', 'creator']);

        return Inertia::render('bookings/show', [
            'booking' => BookingPresenter::detail($booking),
            'activity' => $booking->activities()->with('user')->limit(60)->get()
                ->map(BookingPresenter::activity(...))->all(),
            'team' => LeadPresenter::team($user),
            'units' => self::unitChoices($user, $booking),
            'customers' => self::customerChoices($user),
            'options' => BookingPresenter::options(),
            'can' => [
                'update' => $user->can('update', $booking),
                'cancel' => $user->can('cancel', $booking),
            ],
        ]);
    }

    public function store(BookingRequest $request, SaveBooking $save): RedirectResponse
    {
        $booking = $save->create($request->bookingData(), $request->user());
        $this->toast("Sale {$booking->reference} recorded.");

        return to_route('bookings.show', $booking);
    }

    public function update(BookingRequest $request, Booking $booking, SaveBooking $save): RedirectResponse
    {
        $save->update($booking, $request->bookingData(), $request->user());
        $this->toast('Sale saved.');

        return back();
    }

    /** Cancel a sale and free the unit. */
    public function cancel(Request $request, Booking $booking, SaveBooking $save): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $request->merge(['refund_amount' => IndianInput::rupees($request->input('refund_amount'))]);

        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:255'],
            'refund_amount' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'refunded_on' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'cancellation_reason.required' => 'Say why the sale was cancelled.',
        ]);

        $refund = ($data['refund_amount'] ?? null) === null ? null : (int) $data['refund_amount'] * 100;
        $save->cancel($booking, $data['cancellation_reason'], $refund, $data['refunded_on'] ?? null, $request->user());

        $this->toast("Sale {$booking->reference} cancelled and the unit is available again.");

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private static function validatedFilters(Request $request): array
    {
        return array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string', Rule::in([...array_column(BookingStatus::options(), 'value'), 'live'])],
            'assigned_to' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]), fn ($v): bool => $v !== null && $v !== '');
    }

    /**
     * Units that can still be sold, plus the one this sale already holds.
     *
     * @return list<array{value: string, label: string}>
     */
    private static function unitChoices(User $user, ?Booking $booking): array
    {
        $sold = Booking::query()->withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->whereNull('deleted_at')
            ->where('status', '!=', BookingStatus::Cancelled)
            ->when($booking, fn ($q, Booking $b) => $q->whereKeyNot($b->id))
            ->pluck('property_id');

        return array_values(Property::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->whereNotIn('id', $sold)
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'reference', 'unit_number', 'locality'])
            ->map(fn (Property $p): array => [
                'value' => (string) $p->id,
                'label' => ($p->unit_number ? "Unit {$p->unit_number}, " : '').$p->name.' ('.$p->reference.')',
            ])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function customerChoices(User $user): array
    {
        return array_values(Customer::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'mobile'])
            ->map(fn (Customer $c): array => ['value' => (string) $c->id, 'label' => "{$c->name}, {$c->mobile}"])
            ->all());
    }
}
