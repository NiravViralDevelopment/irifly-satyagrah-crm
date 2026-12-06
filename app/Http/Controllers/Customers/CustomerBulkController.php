<?php

namespace App\Http\Controllers\Customers;

use App\Actions\Customers\AssignCustomer;
use App\Actions\Customers\SaveCustomer;
use App\Enums\CustomerType;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Assign, change type or delete many customers at once. Managers and above only. */
class CustomerBulkController extends Controller
{
    public function __invoke(Request $request, AssignCustomer $assign, SaveCustomer $save): RedirectResponse
    {
        Gate::authorize('manage', Customer::class);
        $user = $request->user();

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['assign', 'type', 'delete'])],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'type' => ['required_if:action,type', 'nullable', Rule::enum(CustomerType::class)],
        ]);

        // The company scope limits this to the user's own company.
        $customers = Customer::query()->whereIn('id', $data['ids'])->get();

        DB::transaction(function () use ($customers, $data, $user, $assign, $save): void {
            $assignee = ($data['action'] === 'assign' && ! empty($data['assigned_to']))
                ? User::query()->teammatesOf($user)->findOrFail($data['assigned_to'])
                : null;

            foreach ($customers as $customer) {
                match ($data['action']) {
                    'assign' => $assign->handle($customer, $assignee, $user),
                    'type' => $save->update($customer, ['type' => $data['type']], $user),
                    'delete' => $customer->delete(),
                };
            }
        });

        $n = $customers->count();
        $noun = $n === 1 ? 'customer' : 'customers';

        $this->toast(match ($data['action']) {
            'assign' => "{$n} {$noun} reassigned.",
            'type' => 'Type changed to '.CustomerType::from($data['type'])->label()." for {$n} {$noun}.",
            'delete' => "{$n} {$noun} deleted.",
        });

        return back();
    }
}
