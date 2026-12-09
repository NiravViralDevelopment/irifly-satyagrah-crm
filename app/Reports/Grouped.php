<?php

namespace App\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Counts and sums grouped by one column, as plain arrays. The column names
 * come from the report classes, never from the request.
 */
final class Grouped
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     * @param  literal-string|null  $sum
     * @return array<int|string, array{n: int, total: int}>
     */
    public static function by(Builder $query, string $column, ?string $sum = null): array
    {
        $select = $sum === null
            ? "{$column} as k, count(*) as n, 0 as total"
            : "{$column} as k, count(*) as n, coalesce(sum({$sum}), 0) as total";

        $out = [];

        foreach ($query->toBase()->selectRaw($select)->groupBy($column)->get() as $row) {
            $key = $row->k === null ? '' : (is_numeric($row->k) ? (int) $row->k : (string) $row->k);
            $out[$key] = ['n' => (int) $row->n, 'total' => (int) $row->total];
        }

        return $out;
    }

    /**
     * Two columns at once, such as source and status.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $first
     * @param  literal-string  $second
     * @return array<string, array<string, int>> first => second => count
     */
    public static function pairs(Builder $query, string $first, string $second): array
    {
        $out = [];

        foreach ($query->toBase()->selectRaw("{$first} as a, {$second} as b, count(*) as n")->groupBy($first, $second)->get() as $row) {
            $out[(string) $row->a][(string) $row->b] = (int) $row->n;
        }

        return $out;
    }

    /** Share as a whole percentage; 0 when there is nothing to share. */
    public static function percent(int $part, int $whole): int
    {
        return $whole > 0 ? (int) round(100 * $part / $whole) : 0;
    }
}
