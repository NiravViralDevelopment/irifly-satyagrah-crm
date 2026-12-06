<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * A reporting period in the group's time zone, and the period before it to
 * compare with. Financial years run April to March.
 */
final class ReportPeriod
{
    public const OPTIONS = [
        'month' => 'This month',
        'last_month' => 'Last month',
        '30d' => 'Last 30 days',
        'quarter' => 'This quarter',
        'fy' => 'This financial year',
    ];

    private function __construct(
        public readonly string $value,
        public readonly string $label,
        /** Start, in UTC. */
        public readonly CarbonImmutable $from,
        /** End, in UTC. */
        public readonly CarbonImmutable $to,
        public readonly CarbonImmutable $previousFrom,
        public readonly CarbonImmutable $previousTo,
        /** "last month", for "12 last month". */
        public readonly string $previousLabel,
        public readonly string $timezone,
    ) {}

    public static function make(?string $value, string $timezone, ?CarbonImmutable $now = null): self
    {
        $now = ($now ?? CarbonImmutable::now())->setTimezone($timezone);
        $value = array_key_exists((string) $value, self::OPTIONS) ? (string) $value : 'month';

        [$from, $to, $prevFrom, $prevTo, $prevLabel] = match ($value) {
            'last_month' => [
                $now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth(),
                $now->subMonthsNoOverflow(2)->startOfMonth(), $now->subMonthsNoOverflow(2)->endOfMonth(),
                'the month before',
            ],
            '30d' => [
                $now->subDays(29)->startOfDay(), $now->endOfDay(),
                $now->subDays(59)->startOfDay(), $now->subDays(30)->endOfDay(),
                'the 30 days before',
            ],
            'quarter' => [
                $now->startOfQuarter(), $now->endOfQuarter(),
                $now->startOfQuarter()->subMonthsNoOverflow(3), $now->startOfQuarter()->subSecond(),
                'last quarter',
            ],
            'fy' => (function () use ($now): array {
                $start = $now->month >= 4 ? $now->setDate($now->year, 4, 1)->startOfDay() : $now->setDate($now->year - 1, 4, 1)->startOfDay();

                return [$start, $start->addYear()->subSecond(), $start->subYear(), $start->subSecond(), 'last financial year'];
            })(),
            default => [
                $now->startOfMonth(), $now->endOfMonth(),
                $now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth(),
                'last month',
            ],
        };

        return new self($value, self::OPTIONS[$value], $from->utc(), $to->utc(), $prevFrom->utc(), $prevTo->utc(), $prevLabel, $timezone);
    }

    /** "1 Dec to 6 Dec 2026": the part of the period that has happened. */
    public function describe(?CarbonImmutable $now = null): string
    {
        $now = ($now ?? CarbonImmutable::now())->setTimezone($this->timezone);
        $from = $this->from->setTimezone($this->timezone);
        $to = $this->to->setTimezone($this->timezone);
        $end = $to->lessThan($now) ? $to : $now;

        if ($this->value === 'fy') {
            return 'FY '.$from->format('Y').'-'.$from->addYear()->format('y').', '.$from->format('j M').' to '.$end->format('j M Y');
        }

        return $from->format('j M').' to '.$end->format('j M Y');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (string $v, string $l): array => ['value' => $v, 'label' => $l], array_keys(self::OPTIONS), self::OPTIONS);
    }
}
