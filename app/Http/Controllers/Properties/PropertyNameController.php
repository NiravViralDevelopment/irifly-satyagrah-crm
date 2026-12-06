<?php

namespace App\Http\Controllers\Properties;

use App\Enums\PropertyActivityType;
use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Renames a listing, usually a unit whose default number (12) becomes the
 * builder's own (P2324). Two units in one project cannot share a number.
 */
class PropertyNameController extends Controller
{
    public function __invoke(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);

        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:150']],
            ['name.required' => 'Enter the unit number or listing name.'],
        );

        $name = $data['name'];
        $from = $property->name;

        if ($name === $from) {
            return back();
        }

        $taken = Property::query()
            ->whereKeyNot($property->id)
            ->where('project_id', $property->project_id)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($property->project_id !== null && $taken) {
            return back()->withErrors(['name' => "{$name} is already used in this project."]);
        }

        $property->forceFill(['name' => $name])->save();
        $property->log(PropertyActivityType::Updated, $request->user(), null, ['renamed' => ['from' => $from, 'to' => $name]]);

        $this->toast("Renamed to {$name}.");

        return back();
    }
}
