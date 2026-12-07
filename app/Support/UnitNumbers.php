<?php

namespace App\Support;

use App\Models\Property;
use InvalidArgumentException;

/**
 * Unit numbers for a project's new cards: 1, 2, 3 ... carrying on after the
 * highest plain number already in the project, and skipping numbers in use.
 * Each card's number can then be changed to the builder's own, such as P2324.
 */
final class UnitNumbers
{
    public const MAX = 1000;

    /**
     * @param  list<string>  $existing  numbers already in the project
     * @return list<string>
     */
    public static function next(array $existing, int $count): array
    {
        if ($count < 1 || $count > self::MAX) {
            throw new InvalidArgumentException('Add between 1 and '.self::MAX.' units at a time.');
        }

        $taken = array_flip(array_map(fn (string $n): string => mb_strtolower(trim($n)), $existing));
        $plain = array_filter($existing, fn (string $n): bool => ctype_digit(trim($n)));
        $n = $plain === [] ? 1 : max(array_map('intval', $plain)) + 1;
        $numbers = [];

        while (count($numbers) < $count) {
            if (! array_key_exists((string) $n, $taken)) {
                $numbers[] = (string) $n;
            }

            $n++;
        }

        return $numbers;
    }

    /** Whether another listing in the project already has this number (case ignored). */
    public static function taken(?int $projectId, string $number, ?int $exceptId = null): bool
    {
        if ($projectId === null) {
            return false;
        }

        return Property::query()
            ->where('project_id', $projectId)
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->whereRaw('lower(unit_number) = ?', [mb_strtolower(trim($number))])
            ->exists();
    }

    /** The name a new unit card gets: "House 12". */
    public static function defaultName(string $typeLabel, string $number): string
    {
        return "{$typeLabel} {$number}";
    }
}
