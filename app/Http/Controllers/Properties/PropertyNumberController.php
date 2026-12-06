<?php

namespace App\Http\Controllers\Properties;

use App\Enums\PropertyActivityType;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Support\UnitNumbers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Changes a unit's number, from the default 12 to the builder's own P2324.
 * A card still named after its old number ("House 12") is renamed with it.
 */
class PropertyNumberController extends Controller
{
    public function __invoke(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);

        $request->merge(['unit_number' => trim((string) $request->input('unit_number'))]);
        $data = $request->validate(
            ['unit_number' => ['required', 'string', 'max:30']],
            ['unit_number.required' => 'Enter the unit number.', 'unit_number.max' => 'Keep the unit number to 30 characters.'],
        );

        $to = $data['unit_number'];
        $from = $property->unit_number;

        if ($to === $from) {
            return back();
        }

        if (UnitNumbers::taken($property->project_id, $to, $property->id)) {
            return back()->withErrors(['unit_number' => "Unit {$to} is already in this project."]);
        }

        $type = $property->property_type->label();
        $name = $property->name;

        if ($from !== null && in_array($name, [$from, UnitNumbers::defaultName($type, $from)], true)) {
            $name = $name === $from ? $to : UnitNumbers::defaultName($type, $to);
        }

        $property->forceFill(['unit_number' => $to, 'name' => $name])->save();
        $property->log(PropertyActivityType::Updated, $request->user(), null, ['renumbered' => ['from' => $from, 'to' => $to]]);

        $this->toast("Unit number changed to {$to}.");

        return back();
    }
}
