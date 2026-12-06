<?php

namespace App\Http\Requests;

use App\Enums\PropertyType;
use App\Support\UnitNumbers;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The "Units" part of the project form: what the project sells and how many.
 * Cards are numbered 1, 2, 3 ...; each number can be changed on its card.
 * Optional when adding a project; required for "Add units".
 */
final class UnitSpec
{
    /**
     * @return array{unit_type: string, unit_count: int}|null  null when no units were asked for
     */
    public static function validate(Request $request, bool $required): ?array
    {
        if (! $required && ! $request->filled('unit_type')) {
            return null;
        }

        /** @var array{unit_type: string, unit_count: int} */
        return $request->validate([
            'unit_type' => ['required', Rule::enum(PropertyType::class)],
            'unit_count' => ['required', 'integer', 'min:1', 'max:'.UnitNumbers::MAX],
        ], [
            'unit_type.required' => 'Choose what the project sells.',
            'unit_count.required' => 'Enter how many units the project has.',
            'unit_count.min' => 'Enter at least 1 unit.',
            'unit_count.max' => 'Add up to '.UnitNumbers::MAX.' units at a time.',
        ]);
    }
}
