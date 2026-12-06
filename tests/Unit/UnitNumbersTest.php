<?php

namespace Tests\Unit;

use App\Support\UnitNumbers;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class UnitNumbersTest extends TestCase
{
    public function test_a_new_project_is_numbered_from_1(): void
    {
        $this->assertSame(['1', '2', '3'], UnitNumbers::next([], 3));
    }

    public function test_more_units_carry_on_after_the_highest_plain_number(): void
    {
        // 2 was renamed to P2324, so new cards carry on from 3 and never reuse a number.
        $this->assertSame(['4', '5'], UnitNumbers::next(['1', 'P2324', '3'], 2));
        $this->assertSame(['1', '2'], UnitNumbers::next(['B-101', 'B-102'], 2));
    }

    public function test_the_default_name_follows_the_type(): void
    {
        $this->assertSame('House 12', UnitNumbers::defaultName('House', '12'));
    }

    public function test_too_many_units_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UnitNumbers::next([], UnitNumbers::MAX + 1);
    }
}
