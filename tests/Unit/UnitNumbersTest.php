<?php

namespace Tests\Unit;

use App\Support\UnitNumbers;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class UnitNumbersTest extends TestCase
{
    public function test_a_sequence_with_a_prefix_and_padding(): void
    {
        $this->assertSame(['B001', 'B002', 'B003'], UnitNumbers::make(['scheme' => 'sequence', 'prefix' => 'B', 'start' => 1, 'count' => 3, 'digits' => 3]));
        $this->assertSame(['9', '10', '11'], UnitNumbers::make(['scheme' => 'sequence', 'prefix' => '', 'start' => 9, 'count' => 3, 'digits' => 1]));
        $this->assertSame(['P3101', 'P3102'], UnitNumbers::make(['scheme' => 'sequence', 'prefix' => 'P', 'start' => 3101, 'count' => 2, 'digits' => 4]));
    }

    public function test_numbers_by_floor(): void
    {
        $names = UnitNumbers::make(['scheme' => 'floor', 'prefix' => 'P', 'floor_from' => 1, 'floor_to' => 31, 'per_floor' => 4]);

        $this->assertCount(124, $names);
        $this->assertSame(['P101', 'P102', 'P103', 'P104', 'P201'], array_slice($names, 0, 5));
        $this->assertSame('P3103', $names[122]);
        $this->assertSame('G01', UnitNumbers::make(['scheme' => 'floor', 'prefix' => 'G', 'floor_from' => 0, 'floor_to' => 0, 'per_floor' => 1])[0]);
    }

    public function test_too_many_units_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UnitNumbers::make(['scheme' => 'sequence', 'count' => UnitNumbers::MAX + 1]);
    }
}
