<?php

namespace Tests\Unit;

use App\Support\BookingLedger;
use PHPUnit\Framework\TestCase;

class BookingLedgerTest extends TestCase
{
    /** @var list<array{label: string, amount: int, due_on: string|null}> */
    private array $schedule = [
        ['label' => 'On booking', 'amount' => 1_000, 'due_on' => '2026-11-01'],
        ['label' => 'On agreement', 'amount' => 2_000, 'due_on' => '2026-12-01'],
        ['label' => 'On possession', 'amount' => 7_000, 'due_on' => '2027-06-01'],
    ];

    public function test_payments_cover_the_oldest_instalment_first(): void
    {
        $l = BookingLedger::of(10_000, 1_500, 0, $this->schedule, '2026-11-15');

        $this->assertSame(['paid', 'part', 'upcoming'], array_column($l['installments'], 'state'));
        $this->assertSame([1_000, 500, 0], array_column($l['installments'], 'paid'));
        $this->assertSame(8_500, $l['balance']);
        $this->assertSame(0, $l['overdue']);
        $this->assertSame(['label' => 'On agreement', 'amount' => 1_500, 'due_on' => '2026-12-01'], $l['next']);
    }

    public function test_an_unpaid_instalment_past_its_date_is_overdue(): void
    {
        $l = BookingLedger::of(10_000, 1_500, 0, $this->schedule, '2026-12-10');

        $this->assertSame('overdue', $l['installments'][1]['state']);
        $this->assertSame(1_500, $l['overdue']);
    }

    public function test_a_sale_paid_in_full_owes_nothing(): void
    {
        $l = BookingLedger::of(10_000, 10_000, 0, $this->schedule, '2027-12-01');

        $this->assertSame(['paid', 'paid', 'paid'], array_column($l['installments'], 'state'));
        $this->assertSame(0, $l['balance']);
        $this->assertSame(0, $l['overdue']);
        $this->assertNull($l['next']);
    }

    public function test_a_schedule_short_of_the_net_value_says_how_much_is_unscheduled(): void
    {
        $l = BookingLedger::of(12_000, 0, 0, $this->schedule, '2026-10-01');

        $this->assertSame(10_000, $l['scheduled']);
        $this->assertSame(2_000, $l['unscheduled']);
    }

    public function test_without_a_schedule_only_the_balance_is_known(): void
    {
        $l = BookingLedger::of(10_000, 3_000, 2_000, [], '2026-12-01');

        $this->assertSame(7_000, $l['balance']);
        $this->assertSame(2_000, $l['pending']);
        $this->assertSame(0, $l['overdue']);
        $this->assertNull($l['next']);
        $this->assertSame(10_000, $l['unscheduled']);
    }
}
