<?php

namespace App\Http\Controllers\Properties;

use App\Actions\Properties\ChangePropertyStatus;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PropertyStatusController extends Controller
{
    public function __invoke(Request $request, Property $property, ChangePropertyStatus $change): RedirectResponse
    {
        Gate::authorize('update', $property);

        $data = $request->validate([
            'status' => ['required', Rule::enum(PropertyStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = PropertyStatus::from($data['status']);
        $change->handle($property, $status, $request->user(), $data['note'] ?? null);

        $this->toast("Marked as {$status->label()}.");

        return back();
    }
}
