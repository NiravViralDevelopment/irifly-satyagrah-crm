<?php

namespace App\Actions\Customers;

use App\Enums\CustomerActivityType;
use App\Models\Customer;
use App\Models\User;
use InvalidArgumentException;

final class AssignCustomer
{
    /** Give a customer to a teammate (their relationship manager), or unassign with null. */
    public function handle(Customer $customer, ?User $assignee, User $by): Customer
    {
        if ($assignee !== null && $assignee->company_id !== $customer->company_id) {
            throw new InvalidArgumentException('A customer can only be assigned within its own company.');
        }

        if ($customer->assigned_to === $assignee?->id) {
            return $customer;
        }

        $customer->assigned_to = $assignee?->id;
        $customer->save();

        $customer->log(CustomerActivityType::Assigned, $by, null, [
            'to' => $assignee?->name,
            'to_id' => $assignee?->id,
        ]);

        return $customer;
    }
}
