<?php

namespace App\Http\Controllers\Properties;

use App\Actions\Properties\ChangePropertyStatus;
use App\Actions\Properties\SaveProperty;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Assign, change status or delete many listings at once. Managers and above only. */
class PropertyBulkController extends Controller
{
    public function __invoke(Request $request, ChangePropertyStatus $change, SaveProperty $save): RedirectResponse
    {
        Gate::authorize('manage', Property::class);
        $user = $request->user();

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['assign', 'status', 'delete'])],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'status' => [
                'required_if:action,status',
                'nullable',
                // Booked, sold and rented need a customer each, so they are set one listing at a time.
                Rule::enum(PropertyStatus::class)->only([PropertyStatus::Available, PropertyStatus::Withdrawn]),
            ],
        ]);

        // The company scope limits this to the user's own company.
        $properties = Property::query()->visibleTo($user)->whereIn('id', $data['ids'])->get();

        DB::transaction(function () use ($properties, $data, $user, $change, $save): void {
            foreach ($properties as $property) {
                match ($data['action']) {
                    'assign' => $save->update($property, ['assigned_to' => $data['assigned_to'] ?? null], $user),
                    'status' => $change->handle($property, PropertyStatus::from($data['status']), $user),
                    'delete' => $property->delete(),
                    default => null,
                };
            }
        });

        $n = $properties->count();
        $noun = $n === 1 ? 'listing' : 'listings';

        $this->toast(match ($data['action']) {
            'assign' => "{$n} {$noun} reassigned.",
            'status' => "{$n} {$noun} marked as ".mb_strtolower(PropertyStatus::from($data['status'])->label()).'.',
            'delete' => "{$n} {$noun} deleted.",
            default => "{$n} {$noun} updated.",
        });

        return back();
    }
}
