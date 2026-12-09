<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * How old the money owed on a sale is. Takes the instalment rows that
 * BookingLedger::of() returns and sorts what is still owing into the usual
 * receivables buckets, by days past the due date.
 */
final class Ageing
{
    /** Bucket key => [first day, last day] past due. */
    public const BUCKETS = [
        '1_30' => [1, 30],
        '31_60' => [31, 60],
        '61_90' => [61, 90],
        'over_90' => [91, PHP_INT_MAX],
    ];

    public const LABELS = [
        '1_30' => '1 to 30 days',
        '31_60' => '31 to 60 days',
        '61_90' => '61 to 90 days',
        'over_90' => 'Over 90 days',
    ];

    /**
     * @param  list<array{amount: int, paid: int, due_on: string|null, state: string}>  $rows
     * @param  string  $today  Y-m-d in the group's time zone
     * @return array{buckets: array<string, int>, overdue: int, oldestDueOn: string|null, days: int, dueSoon: int}
     */
    public static function of(array $rows, string $today, int $soonDays = 30): array
    {
        $buckets = array_fill_keys(array_keys(self::BUCKETS), 0);
        $overdue = 0;
        $oldest = null;
        $dueSoon = 0;
        $todayDate = new DateTimeImmutable($today);
        $soonEnd = $todayDate->modify("+{$soonDays} days")->format('Y-m-d');

        foreach ($rows as $row) {
            $owing = max(0, $row['amount'] - $row['paid']);

            if ($owing === 0 || $row['due_on'] === null) {
                continue;
            }

            if ($row['due_on'] < $today) {
                $days = (int) $todayDate->diff(new DateTimeImmutable($row['due_on']))->days;

                foreach (self::BUCKETS as $key => [$first, $last]) {
                    if ($days >= $first && $days <= $last) {
                        $buckets[$key] += $owing;
                        break;
                    }
                }

                $overdue += $owing;
                $oldest = $oldest === null || $row['due_on'] < $oldest ? $row['due_on'] : $oldest;

                continue;
            }

            if ($row['due_on'] <= $soonEnd) {
                $dueSoon += $owing;
            }
        }

        return [
            'buckets' => $buckets,
            'overdue' => $overdue,
            'oldestDueOn' => $oldest,
            'days' => $oldest === null ? 0 : (int) $todayDate->diff(new DateTimeImmutable($oldest))->days,
            'dueSoon' => $dueSoon,
        ];
    }
}
