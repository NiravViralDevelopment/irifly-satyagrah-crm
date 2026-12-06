<?php

namespace App\Http\Controllers\Properties;

use App\Enums\PropertyActivityType;
use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Add a note to a listing's timeline. Anyone in the company can note what a visitor or owner said. */
class PropertyActivityController extends Controller
{
    public function __invoke(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('view', $property);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ], ['body.required' => 'Write the note before saving.']);

        $property->log(PropertyActivityType::Note, $request->user(), $data['body']);

        $this->toast('Note added.');

        return back();
    }
}
