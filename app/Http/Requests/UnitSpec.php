<?php

namespace App\Http\Requests;

use App\Enums\ListingType;
use App\Enums\PropertyType;
use App\Support\IndianInput;
use App\Support\UnitNumbers;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The "Units" part of the project form: what is sold, how many and how they
 * are numbered. Optional when adding a project; required for "Add units".
 */
final class UnitSpec
{
    /**
     * @return array<string, mixed>|null  null when no units were asked for
     */
    public static function validate(Request $request, bool $required): ?array
    {
        if (! $required && ! $request->filled('unit_type')) {
            return null;
        }

        $request->merge(['unit_price' => IndianInput::rupees($request->input('unit_price'))]);
        $sequence = $request->input('unit_scheme', 'sequence') !== 'floor';

        $data = $request->validate([
            'unit_type' => ['required', Rule::enum(PropertyType::class)],
            'unit_scheme' => ['required', Rule::in(['sequence', 'floor'])],
            'unit_prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-\/]*$/'],
            'unit_start' => [$sequence ? 'required' : 'nullable', 'integer', 'min:0', 'max:999999'],
            'unit_count' => [$sequence ? 'required' : 'nullable', 'integer', 'min:1', 'max:'.UnitNumbers::MAX],
            'unit_digits' => ['nullable', 'integer', 'min:1', 'max:6'],
            'floor_from' => [$sequence ? 'nullable' : 'required', 'integer', 'min:0', 'max:200'],
            'floor_to' => [$sequence ? 'nullable' : 'required', 'integer', 'min:0', 'max:200', 'gte:floor_from'],
            'per_floor' => [$sequence ? 'nullable' : 'required', 'integer', 'min:1', 'max:99'],
            'listing_type' => ['nullable', Rule::enum(ListingType::class)],
            'unit_price' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'unit_area' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'unit_bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
        ], [
            'unit_type.required' => 'Choose what the project sells.',
            'unit_count.required' => 'Enter how many units.',
            'unit_count.max' => 'Add up to '.UnitNumbers::MAX.' units at a time.',
            'unit_prefix.regex' => 'Use letters, numbers, - or / only, such as B or A-.',
            'floor_to.gte' => 'The last floor must be the same as or above the first.',
        ]);

        if (! $sequence && ($data['floor_to'] - $data['floor_from'] + 1) * $data['per_floor'] > UnitNumbers::MAX) {
            throw ValidationException::withMessages(['per_floor' => 'That makes more than '.UnitNumbers::MAX.' units. Add them in parts.']);
        }

        $data['unit_price'] = isset($data['unit_price']) ? $data['unit_price'] * 100 : 0;

        return $data;
    }
}
