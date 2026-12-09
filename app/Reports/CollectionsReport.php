<?php

namespace App\Reports;

use App\Enums\PaymentMode;
use App\Enums\ReceiptStatus;
use App\Models\Booking;
use App\Models\BookingInstallment;
use App\Models\BookingPayment;
use App\Support\Ageing;
use App\Support\BookingLedger;
use App\Support\ProjectNames;
use Illuminate\Database\Eloquent\Builder;

/**
 * Money: what came in during the period, by status and by mode; and what is
 * owed today on every live sale, aged by how far past its due date it is.
 * Receivables are a picture of today, whatever period is chosen.
 */
final class CollectionsReport
{
    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx): array
    {
        [$from, $to] = $ctx->dates();
        [$prevFrom, $prevTo] = $ctx->previousDates();

        $receipts = self::receipts($ctx, $from, $to);
        $byStatus = Grouped::by(clone $receipts, 'status', 'amount');
        $byMode = Grouped::by((clone $receipts)->where('status', ReceiptStatus::Cleared), 'mode', 'amount');
        $cleared = $byStatus[ReceiptStatus::Cleared->value]['total'] ?? 0;

        $modes = [];
        foreach (PaymentMode::cases() as $mode) {
            if (isset($byMode[$mode->value])) {
                $modes[] = [
                    'label' => $mode->label(),
                    'count' => $byMode[$mode->value]['n'],
                    'amount' => $byMode[$mode->value]['total'],
                    'share' => Grouped::percent($byMode[$mode->value]['total'], $cleared),
                ];
            }
        }
        usort($modes, fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        $dues = self::dues($ctx);
        $totals = ['outstanding' => 0, 'overdue' => 0, 'dueSoon' => 0, 'unscheduled' => 0];
        $buckets = array_fill_keys(array_keys(Ageing::BUCKETS), 0);
        $overdueRows = [];

        foreach ($dues as $row) {
            $totals['outstanding'] += $row['balance'];
            $totals['overdue'] += $row['overdue'];
            $totals['dueSoon'] += $row['dueSoon'];
            $totals['unscheduled'] += $row['unscheduled'];

            foreach ($row['buckets'] as $key => $amount) {
                $buckets[$key] += $amount;
            }

            if ($row['overdue'] > 0) {
                $overdueRows[] = $row;
            }
        }

        usort($overdueRows, fn (array $a, array $b): int => [$b['days'], $b['overdue']] <=> [$a['days'], $a['overdue']]);

        return [
            'summary' => [
                'cleared' => $cleared,
                'previousCleared' => (int) self::receipts($ctx, $prevFrom, $prevTo)->where('status', ReceiptStatus::Cleared)->sum('amount'),
                'clearedCount' => $byStatus[ReceiptStatus::Cleared->value]['n'] ?? 0,
                'pending' => $byStatus[ReceiptStatus::Pending->value]['total'] ?? 0,
                'pendingCount' => $byStatus[ReceiptStatus::Pending->value]['n'] ?? 0,
                'bounced' => $byStatus[ReceiptStatus::Bounced->value]['total'] ?? 0,
                'bouncedCount' => $byStatus[ReceiptStatus::Bounced->value]['n'] ?? 0,
                ...$totals,
                'liveSales' => count($dues),
            ],
            'modes' => $modes,
            'ageing' => array_map(fn (string $key): array => [
                'key' => $key,
                'label' => Ageing::LABELS[$key],
                'amount' => $buckets[$key],
            ], array_keys(Ageing::BUCKETS)),
            'overdue' => array_slice($overdueRows, 0, SalesReport::PAGE_ROWS),
            'moreOverdue' => max(0, count($overdueRows) - SalesReport::PAGE_ROWS),
        ];
    }

    /**
     * Every receipt dated in the period.
     *
     * @return array{headers: list<string>, rows: list<list<string|int>>}
     */
    public static function receiptsCsv(ReportContext $ctx): array
    {
        [$from, $to] = $ctx->dates();

        $rows = [];
        foreach (self::receipts($ctx, $from, $to)->with(['booking.customer', 'booking.property'])->orderBy('paid_on')->orderBy('id')->get() as $p) {
            $booking = $p->booking;
            $rows[] = [
                $p->reference,
                $p->paid_on->toDateString(),
                $booking ? $booking->reference : 'Removed sale',
                $booking && $booking->customer ? $booking->customer->name : '',
                $booking && $booking->property ? Csv::unit($booking->property->unit_number, $booking->property->name) : '',
                $booking ? (ProjectNames::ref($booking->project_id)['name'] ?? 'No project') : '',
                $p->mode->label(),
                (string) $p->instrument,
                (string) $p->bank,
                $p->status->label(),
                $p->is_token ? 'Yes' : 'No',
                Csv::rupees($p->amount),
            ];
        }

        return [
            'headers' => ['Receipt', 'Paid on', 'Booking', 'Customer', 'Unit', 'Project', 'Mode', 'Cheque or UTR', 'Bank', 'Status', 'Token', 'Amount (Rs)'],
            'rows' => $rows,
        ];
    }

    /**
     * What is owed on every live sale today, aged.
     *
     * @return array{headers: list<string>, rows: list<list<string|int>>}
     */
    public static function duesCsv(ReportContext $ctx): array
    {
        $headers = ['Booking', 'Booked on', 'Customer', 'Unit', 'Project', 'Sales person', 'Net value (Rs)', 'Received (Rs)', 'Balance (Rs)', 'Overdue (Rs)'];
        foreach (Ageing::LABELS as $label) {
            $headers[] = $label.' (Rs)';
        }
        array_push($headers, 'Due in 30 days (Rs)', 'Not yet scheduled (Rs)', 'Oldest due date', 'Days overdue');

        $rows = [];
        foreach (self::dues($ctx) as $r) {
            $rows[] = [
                $r['reference'], $r['bookedOn'], $r['customer'], $r['unit'], $r['project'], $r['person'],
                Csv::rupees($r['netValue']), Csv::rupees($r['paid']), Csv::rupees($r['balance']), Csv::rupees($r['overdue']),
                ...array_map(fn (int $v): string => Csv::rupees($v), array_values($r['buckets'])),
                Csv::rupees($r['dueSoon']), Csv::rupees($r['unscheduled']), (string) $r['oldestDueOn'], $r['days'],
            ];
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * One row per live sale with money still owing on it.
     *
     * @return list<array{id: int, reference: string, bookedOn: string, customer: string, unit: string, project: string, person: string, netValue: int, paid: int, balance: int, overdue: int, dueSoon: int, unscheduled: int, buckets: array<string, int>, oldestDueOn: string|null, days: int}>
     */
    private static function dues(ReportContext $ctx): array
    {
        $bookings = Booking::query()->visibleTo($ctx->user)->inProject($ctx->projectId)->live()
            ->withSum(['payments as paid' => fn ($q) => $q->cleared()], 'amount')
            ->with(['installments', 'customer', 'property', 'assignee'])
            ->orderBy('booked_on')->orderBy('id')
            ->get();

        $rows = [];
        foreach ($bookings as $b) {
            $paid = (int) ($b->getAttribute('paid') ?? 0);
            $balance = max(0, $b->net_value - $paid);

            if ($balance === 0) {
                continue;
            }

            $ledger = BookingLedger::of($b->net_value, $paid, 0, array_values($b->installments->map(fn (BookingInstallment $i): array => [
                'label' => $i->label,
                'amount' => $i->amount,
                'due_on' => $i->due_on?->toDateString(),
            ])->all()), $ctx->today);
            $age = Ageing::of($ledger['installments'], $ctx->today);
            // What is owed beyond the schedule: the balance less what the
            // instalments still carry. Paid money settles instalments first.
            $scheduledOwing = max(0, $ledger['scheduled'] - min($paid, $ledger['scheduled']));

            $rows[] = [
                'id' => $b->id,
                'reference' => $b->reference,
                'bookedOn' => $b->booked_on->toDateString(),
                'customer' => $b->customer ? $b->customer->name : 'Removed customer',
                'unit' => $b->property ? Csv::unit($b->property->unit_number, $b->property->name) : 'Removed unit',
                'project' => ProjectNames::ref($b->project_id)['name'] ?? 'No project',
                'person' => $b->assignee ? $b->assignee->name : 'Not assigned',
                'netValue' => $b->net_value,
                'paid' => $paid,
                'balance' => $balance,
                'overdue' => $age['overdue'],
                'dueSoon' => $age['dueSoon'],
                'unscheduled' => max(0, $balance - $scheduledOwing),
                'buckets' => $age['buckets'],
                'oldestDueOn' => $age['oldestDueOn'],
                'days' => $age['days'],
            ];
        }

        return $rows;
    }

    /** @return Builder<BookingPayment> */
    private static function receipts(ReportContext $ctx, string $from, string $to): Builder
    {
        return BookingPayment::query()
            ->whereIn('booking_id', Booking::query()->visibleTo($ctx->user)->inProject($ctx->projectId)->select('bookings.id'))
            ->whereDate('paid_on', '>=', $from)
            ->whereDate('paid_on', '<=', $to);
    }
}
