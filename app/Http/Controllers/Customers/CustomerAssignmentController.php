<?php

namespace App\Http\Controllers\Customers;

use App\Actions\Customers\AssignCustomer;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CustomerAssignmentController extends Controller
{
    public function __invoke(Request $request, Customer $customer, AssignCustomer $assign): RedirectResponse
    {
        Gate::authorize('update', $customer);
        Gate::authorize('manage', Customer::class);
        $user = $request->user();

        $data = $request->validate([
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
        ], ['assigned_to.exists' => 'Choose an active member of your team.']);

        $assignee = isset($data['assigned_to']) ? User::query()->teammatesOf($user)->findOrFail((int) $data['assigned_to']) : null;
        $assign->handle($customer, $assignee, $user);

        $this->toast($assignee ? "Assigned to {$assignee->name}." : 'Customer unassigned.');

        return back();
    }
}
