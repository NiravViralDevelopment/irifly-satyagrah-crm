<?php

namespace App\Reports;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Support\ProjectNames;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sales booked in the period: how many, for how much, in which project and by
 * whom, against the period before; and the sales cancelled in the period.
 * Values are net of discount and in paise.
 */
final class SalesReport
{
    /** Rows shown on the page; the export carries them all. */
    public const PAGE_ROWS = 100;

    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx): array
    {
        [$from, $to] = $ctx->dates();
        [$prevFrom, $prevTo] = $ctx->previousDates();

        $booked = self::base($ctx)->live()->datedBetween('booked_on', $from, $to);
        $before = self::base($ctx)->live()->datedBetween('booked_on', $prevFrom, $prevTo);
        $cancelled = self::base($ctx)->where('status', BookingStatus::Cancelled)->datedBetween('cancelled_on', $from, $to);

        $count = (clone $booked)->count();
        $value = (int) (clone $booked)->sum('net_value');
        $discount = (int) (clone $booked)->sum('discount');

        $byProject = [];
        foreach (Grouped::by(clone $booked, 'project_id', 'net_value') as $projectId => $g) {
            $byProject[] = [
                'name' => ProjectNames::ref($projectId === '' ? null : (int) $projectId)['name'] ?? 'No project',
                'count' => $g['n'],
                'value' => $g['total'],
                'share' => Grouped::percent($g['total'], $value),
            ];
        }
        usort($byProject, fn (array $a, array $b): int => $b['value'] <=> $a['value']);

        $people = self::people($ctx);
        $byPerson = [];
        foreach (Grouped::by(clone $booked, 'assigned_to', 'net_value') as $userId => $g) {
            $byPerson[] = [
                'name' => $userId === '' ? 'Not assigned' : ($people[(int) $userId] ?? 'Former member'),
                'count' => $g['n'],
                'value' => $g['total'],
                'share' => Grouped::percent($g['total'], $value),
            ];
        }
        usort($byPerson, fn (array $a, array $b): int => $b['value'] <=> $a['value']);

        return [
            'summary' => [
                'count' => $count,
                'previousCount' => (clone $before)->count(),
                'value' => $value,
                'previousValue' => (int) (clone $before)->sum('net_value'),
                'average' => $count > 0 ? intdiv($value, $count) : 0,
                'discount' => $discount,
                'cancelled' => (clone $cancelled)->count(),
                'cancelledValue' => (int) (clone $cancelled)->sum('net_value'),
                'refunded' => (int) self::base($ctx)->where('status', BookingStatus::Cancelled)
                    ->datedBetween('refunded_on', $from, $to)->sum('refund_amount'),
            ],
            'byProject' => $byProject,
            'byPerson' => $byPerson,
            'bookings' => self::rows($ctx, self::PAGE_ROWS),
            'more' => max(0, $count - self::PAGE_ROWS),
        ];
    }

    /** @return array{headers: list<string>, rows: list<list<string|int>>} */
    public static function csv(ReportContext $ctx): array
    {
        return [
            'headers' => ['Booking', 'Booked on', 'Status', 'Customer', 'Unit', 'Project', 'Sales person', 'Agreement value (Rs)', 'Discount (Rs)', 'Other charges (Rs)', 'Net value (Rs)'],
            'rows' => array_map(fn (array $r): array => [
                $r['reference'], $r['bookedOn'], $r['status'], $r['customer'], $r['unit'], $r['project'], $r['person'],
                Csv::rupees($r['agreementValue']), Csv::rupees($r['discount']), Csv::rupees($r['otherCharges']), Csv::rupees($r['netValue']),
            ], self::rows($ctx, null)),
        ];
    }

    /**
     * The period's live sales, oldest first.
     *
     * @return list<array{id: int, reference: string, bookedOn: string, status: string, customer: string, unit: string, project: string, person: string, agreementValue: int, discount: int, otherCharges: int, netValue: int}>
     */
    private static function rows(ReportContext $ctx, ?int $limit): array
    {
        [$from, $to] = $ctx->dates();

        $bookings = self::base($ctx)->live()->datedBetween('booked_on', $from, $to)
            ->with(['customer', 'property', 'assignee'])
            ->orderBy('booked_on')->orderBy('id')
            ->when($limit !== null, fn (Builder $q) => $q->limit((int) $limit))
            ->get();

        $rows = [];
        foreach ($bookings as $b) {
            $rows[] = [
                'id' => $b->id,
                'reference' => $b->reference,
                'bookedOn' => $b->booked_on->toDateString(),
                'status' => $b->status->label(),
                'customer' => $b->customer ? $b->customer->name : 'Removed customer',
                'unit' => $b->property ? Csv::unit($b->property->unit_number, $b->property->name) : 'Removed unit',
                'project' => ProjectNames::ref($b->project_id)['name'] ?? 'No project',
                'person' => $b->assignee ? $b->assignee->name : 'Not assigned',
                'agreementValue' => $b->agreement_value,
                'discount' => $b->discount,
                'otherCharges' => $b->other_charges,
                'netValue' => $b->net_value,
            ];
        }

        return $rows;
    }

    /** @return Builder<Booking> */
    private static function base(ReportContext $ctx): Builder
    {
        return Booking::query()->visibleTo($ctx->user)->inProject($ctx->projectId);
    }

    /** @return array<int, string> */
    private static function people(ReportContext $ctx): array
    {
        /** @var array<int, string> $names */
        $names = User::query()->where('company_id', $ctx->user->company_id)->pluck('name', 'id')->all();

        return $names;
    }
}
