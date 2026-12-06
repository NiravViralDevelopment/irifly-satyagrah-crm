<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Unit numbers for a project, as builders write them:
 *  - in a sequence: prefix B, start 1, 3 digits -> B001, B002, B003
 *  - by floor: prefix P, floors 1 to 31, 4 a floor -> P101, P102 ... P3104
 *    (the ground floor, 0, leaves the floor out: prefix G gives G01, G02)
 * Mirrors resources/js/lib/units.ts so the preview matches what is created.
 */
final class UnitNumbers
{
    public const MAX = 1000;

    /**
     * @param  array{scheme: string, prefix?: string|null, start?: int|null, count?: int|null, digits?: int|null, floor_from?: int|null, floor_to?: int|null, per_floor?: int|null}  $spec
     * @return list<string>
     */
    public static function make(array $spec): array
    {
        $prefix = trim((string) ($spec['prefix'] ?? ''));

        if ($spec['scheme'] === 'floor') {
            $from = (int) ($spec['floor_from'] ?? 1);
            $to = (int) ($spec['floor_to'] ?? $from);
            $perFloor = (int) ($spec['per_floor'] ?? 1);

            if ($to < $from || $perFloor < 1 || ($to - $from + 1) * $perFloor > self::MAX) {
                throw new InvalidArgumentException('Too many units, or the floors are the wrong way round.');
            }

            $names = [];

            for ($floor = $from; $floor <= $to; $floor++) {
                for ($unit = 1; $unit <= $perFloor; $unit++) {
                    $names[] = $prefix.($floor === 0 ? '' : $floor).str_pad((string) $unit, 2, '0', STR_PAD_LEFT);
                }
            }

            return $names;
        }

        $start = (int) ($spec['start'] ?? 1);
        $count = (int) ($spec['count'] ?? 0);
        $digits = (int) ($spec['digits'] ?? 1);

        if ($count < 1 || $count > self::MAX) {
            throw new InvalidArgumentException('Add between 1 and '.self::MAX.' units at a time.');
        }

        return array_map(
            fn (int $n): string => $prefix.str_pad((string) $n, max(1, $digits), '0', STR_PAD_LEFT),
            range($start, $start + $count - 1),
        );
    }
}
