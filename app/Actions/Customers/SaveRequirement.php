<?php

namespace App\Actions\Customers;

use App\Enums\CustomerActivityType;
use App\Enums\RequirementStatus;
use App\Models\Customer;
use App\Models\CustomerRequirement;
use App\Models\User;

/** Add, change or close a customer's requirement, noting it in the customer's timeline. */
final class SaveRequirement
{
    public const FIELDS = [
        'intent', 'property_category', 'property_type', 'bedrooms', 'budget_from', 'budget_to',
        'area_from', 'area_to', 'locations', 'timeline', 'loan_required', 'notes', 'status',
    ];

    /**
     * @param  array<string, mixed>  $data  validated (budgets in paise)
     */
    public function create(Customer $customer, array $data, User $by, bool $log = true): CustomerRequirement
    {
        $requirement = new CustomerRequirement;
        $requirement->company_id = $customer->company_id;
        $requirement->customer_id = $customer->id;
        $requirement->created_by = $by->id;
        $requirement->fill(array_intersect_key($data, array_flip(self::FIELDS)));
        $requirement->status ??= RequirementStatus::Active;
        $requirement->save();

        if ($log) {
            $customer->log(CustomerActivityType::RequirementAdded, $by, null, [
                'requirement_id' => $requirement->id,
                'summary' => $requirement->summary(),
            ]);
        }

        return $requirement;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CustomerRequirement $requirement, array $data, User $by): CustomerRequirement
    {
        $requirement->fill(array_intersect_key($data, array_flip(self::FIELDS)));

        if (! $requirement->isDirty()) {
            return $requirement;
        }

        $closed = $requirement->isDirty('status') && $requirement->status !== RequirementStatus::Active;
        $requirement->save();

        $requirement->customer->log(
            $closed ? CustomerActivityType::RequirementClosed : CustomerActivityType::RequirementUpdated,
            $by,
            null,
            [
                'requirement_id' => $requirement->id,
                'summary' => $requirement->summary(),
                'status' => $requirement->status->value,
            ],
        );

        return $requirement;
    }

    public function delete(CustomerRequirement $requirement, User $by): void
    {
        $summary = $requirement->summary();
        $customer = $requirement->customer;
        $requirement->delete();

        $customer->log(CustomerActivityType::RequirementRemoved, $by, null, ['summary' => $summary]);
    }
}
