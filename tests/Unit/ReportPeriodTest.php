<?php

namespace Tests\Unit;

use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ReportPeriodTest extends TestCase
{
    private function at(string $local): CarbonImmutable
    {
        return CarbonImmutable::parse($local, 'Asia/Kolkata');
    }

    public function test_this_month_compares_with_last_month(): void
    {
        $p = ReportPeriod::make('month', 'Asia/Kolkata', $this->at('2026-12-15 10:00'));

        $this->assertSame('2026-12-01 00:00', $p->from->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->assertSame('2026-11-01 00:00', $p->previousFrom->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->assertSame('2026-11-30 23:59', $p->previousTo->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->assertSame('1 Dec to 15 Dec 2026', $p->describe($this->at('2026-12-15 10:00')));
    }

    public function test_the_financial_year_runs_april_to_march(): void
    {
        $p = ReportPeriod::make('fy', 'Asia/Kolkata', $this->at('2027-02-10 10:00'));

        $this->assertSame('2026-04-01', $p->from->setTimezone('Asia/Kolkata')->format('Y-m-d'));
        $this->assertSame('2027-03-31', $p->to->setTimezone('Asia/Kolkata')->format('Y-m-d'));
        $this->assertSame('2025-04-01', $p->previousFrom->setTimezone('Asia/Kolkata')->format('Y-m-d'));
        $this->assertStringStartsWith('FY 2026-27', $p->describe($this->at('2027-02-10 10:00')));
    }

    public function test_an_unknown_range_falls_back_to_this_month(): void
    {
        $this->assertSame('month', ReportPeriod::make('forever', 'Asia/Kolkata')->value);
        $this->assertSame('last quarter', ReportPeriod::make('quarter', 'Asia/Kolkata')->previousLabel);
    }
}
