<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SalesTarget;
use App\Models\User;
use App\Support\IndianInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Setting one month's sales targets for the whole team at once. */
class SalesTargetController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Booking::class);
        $user = $request->user();

        // Money arrives as "25,00,000"; normalise it before validating, as every other money field does.
        $request->merge([
            'targets' => collect((array) $request->input('targets', []))
                ->map(fn ($row): array => [
                    'user_id' => $row['user_id'] ?? null,
                    'value' => IndianInput::rupees($row['value'] ?? null) ?? 0,
                    'units' => ($row['units'] ?? '') === '' ? 0 : $row['units'],
                ])->values()->all(),
        ]);

        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'targets' => ['required', 'array', 'max:200'],
            'targets.*.user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('company_id', $user->company_id)],
            'targets.*.value' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'targets.*.units' => ['required', 'integer', 'min:0', 'max:10000'],
        ], [
            'targets.*.value.integer' => 'Enter the target in rupees, such as 25,00,000.',
            'targets.*.units.integer' => 'Enter a whole number of units.',
        ]);

        $month = CarbonImmutable::createFromFormat('!Y-m', $data['month']);

        if ($month === null) {
            return back()->withErrors(['month' => 'Choose a month.']);
        }

        $teammates = User::query()->teammatesOf($user)->pluck('id')->all();

        DB::transaction(function () use ($data, $month, $teammates, $user): void {
            foreach ($data['targets'] as $row) {
                if (! in_array((int) $row['user_id'], $teammates, true)) {
                    continue;
                }

                $value = (int) $row['value'] * 100;
                $units = (int) $row['units'];
                $key = ['company_id' => $user->company_id, 'user_id' => (int) $row['user_id'], 'month' => $month->toDateString()];

                // A blank row removes the target rather than storing a zero.
                if ($value === 0 && $units === 0) {
                    SalesTarget::query()->where($key)->delete();

                    continue;
                }

                SalesTarget::query()->updateOrCreate($key, [
                    'target_value' => $value,
                    'target_units' => $units,
                    'created_by' => $user->id,
                ]);
            }
        });

        $this->toast('Targets for '.$month->format('F Y').' saved.');

        return back();
    }
}
