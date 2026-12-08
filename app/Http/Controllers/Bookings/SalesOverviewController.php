<?php

namespace App\Http\Controllers\Bookings;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\LeadPresenter;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Project;
use App\Models\SalesTarget;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The sales dashboard (38), targets (48) and team performance (49): what was
 * sold in the period, against the period before and against target.
 */
class SalesOverviewController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);
        $user = $request->user();
        $tz = CurrentCompany::timezone();
        $period = ReportPeriod::make($request->query('range'), $tz);
        $projectId = CurrentProject::id();
        $manager = $user->canManageLeads();

        // booked_on is a local date, so compare it with local dates.
        $range = [$period->from->setTimezone($tz)->toDateString(), $period->to->setTimezone($tz)->toDateString()];
        $previous = [$period->previousFrom->setTimezone($tz)->toDateString(), $period->previousTo->setTimezone($tz)->toDateString()];

        $sales = fn (): Builder => Booking::query()->visibleTo($user)->inProject($projectId);

        $count = fn (string $from, string $to): int => $sales()->live()->datedBetween('booked_on', $from, $to)->count();
        $value = fn (string $from, string $to): int => (int) $sales()->live()->datedBetween('booked_on', $from, $to)->sum('net_value');
        // Every cleared payment counts once, on the day it was paid, whatever became of the sale.
        $collected = fn (string $from, string $to): int => (int) BookingPayment::query()->cleared()
            ->whereIn('booking_id', $sales()->select('id'))
            ->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)
            ->sum('amount');
        $cancelled = fn (string $from, string $to): int => $sales()->where('status', BookingStatus::Cancelled)
            ->datedBetween('cancelled_on', $from, $to)->count();

        $kpis = [
            ['key' => 'sales', 'label' => 'Sales', 'value' => $count(...$range), 'previous' => $count(...$previous),
                'hint' => 'Units booked, not counting cancelled.', 'goodWhenUp' => true, 'format' => 'number'],
            ['key' => 'value', 'label' => 'Sales value', 'value' => $value(...$range), 'previous' => $value(...$previous),
                'hint' => 'Net of discounts, with other charges.', 'goodWhenUp' => true, 'format' => 'money'],
            ['key' => 'collected', 'label' => 'Collected', 'value' => $collected(...$range), 'previous' => $collected(...$previous),
                'hint' => 'Cleared payments, by the date paid.', 'goodWhenUp' => true, 'format' => 'money'],
            ['key' => 'cancelled', 'label' => 'Cancelled', 'value' => $cancelled(...$range), 'previous' => $cancelled(...$previous),
                'hint' => 'Sales called off in the period.', 'goodWhenUp' => false, 'format' => 'number'],
        ];

        $months = $this->monthsIn($period, $tz);
        /** @var list<User> $people */
        $people = $manager ? array_values(User::query()->teammatesOf($user)->orderBy('name')->get()->all()) : [$user];

        return Inertia::render('bookings/overview', [
            'period' => [
                'value' => $period->value,
                'label' => $period->label,
                'description' => $period->describe(),
                'previousLabel' => $period->previousLabel,
            ],
            'periods' => ReportPeriod::options(),
            'scope' => CurrentProject::get()?->name,
            'kpis' => $kpis,
            'target' => $this->targetProgress($user, array_map(fn (User $u): int => $u->id, $people), $months, $range),
            'trend' => $this->trend($sales, $tz),
            'projects' => $projectId === null ? $this->byProject($sales, $range) : [],
            'team' => $this->team($people, $months, $range),
            'targets' => [
                'month' => CarbonImmutable::now($tz)->startOfMonth()->format('Y-m'),
                'rows' => $manager ? $this->targetRows($user, CarbonImmutable::now($tz)->startOfMonth()) : [],
            ],
            'can' => ['setTargets' => $manager],
        ]);
    }

    /**
     * The first day of every month the period touches.
     *
     * @return list<string>
     */
    private function monthsIn(ReportPeriod $period, string $tz): array
    {
        $months = [];
        $cursor = $period->from->setTimezone($tz)->startOfMonth();
        $end = $period->to->setTimezone($tz);

        while ($cursor->lessThanOrEqualTo($end)) {
            $months[] = $cursor->toDateString();
            $cursor = $cursor->addMonthNoOverflow();
        }

        return $months;
    }

    /**
     * Targets for the period against what was sold, across every project:
     * a target belongs to a person, not to a project.
     *
     * @param  list<int>  $userIds
     * @param  list<string>  $months
     * @param  array{string, string}  $range
     * @return array{value: int, units: int, achievedValue: int, achievedUnits: int}|null
     */
    private function targetProgress(User $user, array $userIds, array $months, array $range): ?array
    {
        $targets = SalesTarget::query()->whereIn('user_id', $userIds)->whereIn('month', $months);
        $targetValue = (int) (clone $targets)->sum('target_value');
        $targetUnits = (int) (clone $targets)->sum('target_units');

        if ($targetValue === 0 && $targetUnits === 0) {
            return null;
        }

        $sold = Booking::query()->visibleTo($user)->live()
            ->whereIn('assigned_to', $userIds)
            ->datedBetween('booked_on', ...$range);

        return [
            'value' => $targetValue,
            'units' => $targetUnits,
            'achievedValue' => (int) (clone $sold)->sum('net_value'),
            'achievedUnits' => (clone $sold)->count(),
        ];
    }

    /**
     * Sales by month for the last twelve months.
     *
     * @param  callable(): Builder<Booking>  $sales
     * @return list<array{month: string, sales: int, value: int}>
     */
    private function trend(callable $sales, string $tz): array
    {
        $start = CarbonImmutable::now($tz)->startOfMonth()->subMonthsNoOverflow(11);

        $rows = $sales()->live()
            ->whereDate('booked_on', '>=', $start->toDateString())
            ->get(['booked_on', 'net_value'])
            ->groupBy(fn (Booking $b): string => $b->booked_on->format('Y-m'));

        $out = [];

        for ($i = 0; $i < 12; $i++) {
            $key = $start->addMonthsNoOverflow($i)->format('Y-m');
            $group = $rows->get($key);
            $out[] = [
                'month' => $key,
                'sales' => $group ? $group->count() : 0,
                'value' => $group ? (int) $group->sum('net_value') : 0,
            ];
        }

        return $out;
    }

    /**
     * @param  callable(): Builder<Booking>  $sales
     * @param  array{string, string}  $range
     * @return list<array{id: int|null, name: string, sales: int, value: int}>
     */
    private function byProject(callable $sales, array $range): array
    {
        $rows = $sales()->live()->datedBetween('booked_on', ...$range)
            ->get(['project_id', 'net_value'])
            ->groupBy(fn (Booking $b): string => (string) ($b->project_id ?? 0));

        $names = Project::query()->whereIn('id', $rows->keys()->filter()->map(intval(...)))->pluck('name', 'id');

        return array_values($rows
            ->map(fn ($group, int|string $id): array => [
                'id' => (int) $id === 0 ? null : (int) $id,
                'name' => (int) $id === 0 ? 'No project' : (string) ($names[(int) $id] ?? 'Removed project'),
                'sales' => $group->count(),
                'value' => (int) $group->sum('net_value'),
            ])
            ->sortByDesc('value')
            ->all());
    }

    /**
     * One row per sales person: what they sold in the period against target.
     *
     * @param  list<User>  $people
     * @param  list<string>  $months
     * @param  array{string, string}  $range
     * @return list<array<string, mixed>>
     */
    private function team(array $people, array $months, array $range): array
    {
        $ids = array_map(fn (User $u): int => $u->id, $people);

        $sold = Booking::query()->withoutGlobalScopes()
            ->where('company_id', CurrentCompany::id())
            ->whereNull('deleted_at')
            ->whereIn('assigned_to', $ids)
            ->where(fn ($q) => $q->where(fn ($b) => $b->datedBetween('booked_on', ...$range))
                ->orWhere(fn ($c) => $c->datedBetween('cancelled_on', ...$range)))
            ->get(['assigned_to', 'status', 'booked_on', 'cancelled_on', 'net_value'])
            ->groupBy('assigned_to');

        $targets = SalesTarget::query()->whereIn('user_id', $ids)->whereIn('month', $months)->get()->groupBy('user_id');

        // Money that came in during the period on each person's sales.
        $collected = BookingPayment::query()->cleared()
            ->join('bookings', 'bookings.id', '=', 'booking_payments.booking_id')
            ->whereIn('bookings.assigned_to', $ids)
            ->whereNull('bookings.deleted_at')
            ->whereDate('booking_payments.paid_on', '>=', $range[0])
            ->whereDate('booking_payments.paid_on', '<=', $range[1])
            ->groupBy('bookings.assigned_to')
            ->selectRaw('bookings.assigned_to as person, sum(booking_payments.amount) as total')
            ->pluck('total', 'person');

        $inRange = fn (?CarbonImmutable $d): bool => $d !== null && $d->toDateString() >= $range[0] && $d->toDateString() <= $range[1];

        return array_map(function (User $u) use ($sold, $targets, $collected, $inRange): array {
            $mine = $sold->get($u->id, collect());
            $live = $mine->filter(fn (Booking $b): bool => $b->status->isLive() && $inRange(CarbonImmutable::make($b->booked_on)));
            $target = $targets->get($u->id, collect());

            return [
                ...LeadPresenter::agent($u),
                'sales' => $live->count(),
                'value' => (int) $live->sum('net_value'),
                'collected' => (int) ($collected[$u->id] ?? 0),
                'cancelled' => $mine->filter(fn (Booking $b): bool => $b->status === BookingStatus::Cancelled
                    && $inRange(CarbonImmutable::make($b->cancelled_on)))->count(),
                'targetValue' => (int) $target->sum('target_value'),
                'targetUnits' => (int) $target->sum('target_units'),
            ];
        }, $people);
    }

    /**
     * This month's targets for the team, for the editing sheet.
     *
     * @return list<array{userId: int, name: string, value: int, units: int}>
     */
    private function targetRows(User $user, CarbonImmutable $month): array
    {
        $set = SalesTarget::query()->where('month', $month->toDateString())->get()->keyBy('user_id');

        return array_values(User::query()->teammatesOf($user)->orderBy('name')->get()
            ->map(fn (User $u): array => [
                'userId' => $u->id,
                'name' => $u->name,
                'value' => (int) ($set->get($u->id)->target_value ?? 0),
                'units' => (int) ($set->get($u->id)->target_units ?? 0),
            ])
            ->all());
    }
}
