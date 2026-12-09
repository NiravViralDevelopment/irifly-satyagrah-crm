<?php

namespace App\Reports;

use App\Models\User;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;

/**
 * What every report is run against: who is asking, which project the
 * switcher is on, and the period. Dates for date columns are the period's
 * first and last day in the group's time zone; timestamps use the UTC range.
 */
final class ReportContext
{
    public function __construct(
        public readonly User $user,
        public readonly ?int $projectId,
        public readonly ReportPeriod $period,
        public readonly string $timezone,
        /** Y-m-d in the group's time zone. */
        public readonly string $today,
    ) {}

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function range(): array
    {
        return [$this->period->from, $this->period->to];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function previousRange(): array
    {
        return [$this->period->previousFrom, $this->period->previousTo];
    }

    /** @return array{0: string, 1: string} first and last day, Y-m-d */
    public function dates(): array
    {
        return [
            $this->period->from->setTimezone($this->timezone)->toDateString(),
            $this->period->to->setTimezone($this->timezone)->toDateString(),
        ];
    }

    /** @return array{0: string, 1: string} */
    public function previousDates(): array
    {
        return [
            $this->period->previousFrom->setTimezone($this->timezone)->toDateString(),
            $this->period->previousTo->setTimezone($this->timezone)->toDateString(),
        ];
    }

    /** "this-month" style slug for file names. */
    public function slug(): string
    {
        [$from, $to] = $this->dates();

        return $from.'-to-'.$to;
    }
}
