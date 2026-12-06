<?php

namespace App\Actions\Customers;

use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Create or update a customer from validated data, recording changes in the timeline.
 */
final class SaveCustomer
{
    public const FIELDS = [
        'type', 'name', 'mobile', 'alternate_mobile', 'email', 'preferred_contact', 'address', 'city',
        'pincode', 'occupation', 'organisation', 'date_of_birth', 'source', 'notes',
    ];

    public function __construct(
        private AssignCustomer $assign,
        private SaveRequirement $requirements,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated (mobiles in E.164)
     * @param  array<string, mixed>|null  $requirement  an optional first requirement (budgets in paise)
     */
    public function create(
        array $data,
        User $by,
        CustomerActivityType $how = CustomerActivityType::Created,
        ?array $requirement = null,
        array $meta = [],
    ): Customer {
        return DB::transaction(function () use ($data, $by, $how, $requirement, $meta): Customer {
            $customer = new Customer;
            $customer->company_id = $by->company_id;
            $customer->created_by = $by->id;
            $customer->fill(array_intersect_key($data, array_flip(self::FIELDS)));
            $customer->type ??= CustomerType::Buyer;
            $customer->assigned_to = $data['assigned_to'] ?? ($by->canManageLeads() ? null : $by->id);
            $customer->save();

            $customer->log($how, $by, null, $meta);

            if ($requirement !== null) {
                $this->requirements->create($customer, $requirement, $by, log: false);
            }

            return $customer;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Customer $customer, array $data, User $by): Customer
    {
        return DB::transaction(function () use ($customer, $data, $by): Customer {
            $customer->fill(array_intersect_key($data, array_flip(self::FIELDS)));
            $changed = array_keys($customer->getDirty());
            $customer->save();

            if ($changed !== []) {
                $customer->log(CustomerActivityType::Updated, $by, null, ['fields' => $changed]);
            }

            if (array_key_exists('assigned_to', $data) && $by->canManageLeads()) {
                $assignee = $data['assigned_to'] ? User::query()->teammatesOf($by)->find($data['assigned_to']) : null;
                $this->assign->handle($customer, $assignee, $by);
            }

            return $customer->refresh();
        });
    }
}
