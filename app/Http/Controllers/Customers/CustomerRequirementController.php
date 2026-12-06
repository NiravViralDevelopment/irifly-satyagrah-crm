<?php

namespace App\Http\Controllers\Customers;

use App\Actions\Customers\SaveRequirement;
use App\Http\Controllers\Controller;
use App\Http\Requests\RequirementRequest;
use App\Models\Customer;
use App\Models\CustomerRequirement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** A customer's requirements: add, edit, close (fulfilled or dropped) and remove. */
class CustomerRequirementController extends Controller
{
    public function store(RequirementRequest $request, Customer $customer, SaveRequirement $save): RedirectResponse
    {
        $save->create($customer, $request->requirementData(), $request->user());

        $this->toast('Requirement added.');

        return back();
    }

    public function update(RequirementRequest $request, Customer $customer, CustomerRequirement $requirement, SaveRequirement $save): RedirectResponse
    {
        $save->update($requirement, $request->requirementData(), $request->user());

        $this->toast('Requirement saved.');

        return back();
    }

    public function destroy(Request $request, Customer $customer, CustomerRequirement $requirement, SaveRequirement $save): RedirectResponse
    {
        Gate::authorize('update', $customer);
        $save->delete($requirement, $request->user());

        $this->toast('Requirement removed.');

        return back();
    }
}
