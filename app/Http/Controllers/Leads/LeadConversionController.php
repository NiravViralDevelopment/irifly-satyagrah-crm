<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Customers\ConvertLeadToCustomer;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Turn a lead into a customer profile (or link it to the existing customer with that mobile). */
class LeadConversionController extends Controller
{
    public function __invoke(Request $request, Lead $lead, ConvertLeadToCustomer $convert): RedirectResponse
    {
        Gate::authorize('update', $lead);
        Gate::authorize('create', Customer::class);

        ['customer' => $customer, 'created' => $created, 'already' => $already] = $convert->handle($lead, $request->user());

        $this->toast(match (true) {
            $already => "{$customer->name} is already a customer.",
            $created => "{$customer->name} is now a customer.",
            default => "Linked to {$customer->name}, who already has this mobile number.",
        });

        // An agent may be linked to a customer who is looked after by someone else.
        return $request->user()->can('view', $customer)
            ? to_route('customers.show', $customer)
            : back();
    }
}
