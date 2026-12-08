<?php

namespace App\Support;

/**
 * Where a sale's money stands. Cleared payments are applied to the schedule in
 * order, oldest instalment first, so each instalment reads as paid, part-paid,
 * overdue or upcoming without anyone matching payments to instalments by hand.
 */
final class BookingLedger
{
    /**
     * @param  int  $netValue  paise
     * @param  int  $paid  paise, cleared payments only
     * @param  int  $pending  paise, cheques not yet cleared
     * @param  list<array{label: string, amount: int, due_on: string|null}>  $installments  in schedule order
     * @param  string  $today  Y-m-d in the group's time zone
     * @return array{
     *     paid: int,
     *     pending: int,
     *     balance: int,
     *     overdue: int,
     *     scheduled: int,
     *     unscheduled: int,
     *     next: array{label: string, amount: int, due_on: string|null}|null,
     *     installments: list<array{label: string, amount: int, due_on: string|null, paid: int, state: string}>
     * }
     */
    public static function of(int $netValue, int $paid, int $pending, array $installments, string $today): array
    {
        $left = $paid;
        $overdue = 0;
        $scheduled = 0;
        $next = null;
        $rows = [];

        foreach ($installments as $i) {
            $amount = max(0, $i['amount']);
            $covered = min($left, $amount);
            $left -= $covered;
            $scheduled += $amount;
            $owing = $amount - $covered;
            $pastDue = $i['due_on'] !== null && $i['due_on'] < $today;

            $state = match (true) {
                $owing === 0 => 'paid',
                $pastDue => 'overdue',
                $covered > 0 => 'part',
                default => 'upcoming',
            };

            if ($state === 'overdue') {
                $overdue += $owing;
            }

            if ($next === null && $owing > 0) {
                $next = ['label' => $i['label'], 'amount' => $owing, 'due_on' => $i['due_on']];
            }

            $rows[] = [...$i, 'amount' => $amount, 'paid' => $covered, 'state' => $state];
        }

        return [
            'paid' => $paid,
            'pending' => $pending,
            'balance' => max(0, $netValue - $paid),
            'overdue' => $overdue,
            'scheduled' => $scheduled,
            'unscheduled' => max(0, $netValue - $scheduled),
            'next' => $next,
            'installments' => $rows,
        ];
    }
}
