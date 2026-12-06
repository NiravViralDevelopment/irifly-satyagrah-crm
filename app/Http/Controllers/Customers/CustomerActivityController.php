<?php

namespace App\Http\Controllers\Customers;

use App\Enums\CustomerActivityType;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Add a note or log a call on a customer's timeline. */
class CustomerActivityController extends Controller
{
    public function __invoke(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $data = $request->validate([
            'type' => ['required', Rule::in([CustomerActivityType::Note->value, CustomerActivityType::Call->value])],
            'body' => ['required', 'string', 'max:5000'],
        ], ['body.required' => 'Write what happened before saving.']);

        $type = CustomerActivityType::from($data['type']);
        $customer->log($type, $request->user(), $data['body']);

        if ($type === CustomerActivityType::Call) {
            $customer->forceFill(['last_contacted_at' => now()])->save();
        }

        $this->toast($type === CustomerActivityType::Call ? 'Call logged.' : 'Note added.');

        return back();
    }
}
