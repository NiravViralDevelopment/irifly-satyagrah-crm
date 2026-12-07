<?php

namespace App\Actions\Customers;

use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Support\CurrentProject;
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
     * @param  array<string, mixed>  $meta  extra detail for the activity entry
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
            // The project chosen in the switcher, unless the data (a converted lead) names one.
            $customer->project_id = $data['project_id'] ?? CurrentProject::id();
            $customer->created_by = $by->id;
            $customer->fill(array_intersect_key($data, array_flip(self::FIELDS)));
            $customer->type ??= CustomerType::Buyer;
            $customer->assigned_to = $data['assigned_to'] ?? ($by->canManageLeads() ? null : $by->id);
            $customer->save();

            $customer->log($how, $by, null, $meta);

            if ($requirement !== null) {
                $this->requirements->create($customer, $requirement, $by, log: false);
            }

            // Customers added here or imported also appear in Leads. Customers made from a lead already have one.
            if ($how === CustomerActivityType::Created || $how === CustomerActivityType::Imported) {
                $this->ensureLead($customer, $requirement, $by);
            }

            return $customer;
        });
    }

    /**
     * Link the lead with this mobile number, or add a converted lead, so the
     * pipeline and conversion figures include every customer.
     *
     * @param  array<string, mixed>|null  $requirement
     */
    private function ensureLead(Customer $customer, ?array $requirement, User $by): void
    {
        $existing = Lead::query()
            ->where('company_id', $customer->company_id)
            ->where('mobile', $customer->mobile)
            ->latest()
            ->first();

        if ($existing !== null) {
            if ($existing->customer_id === null) {
                $existing->forceFill(['customer_id' => $customer->id])->save();
                $existing->log(ActivityType::CustomerLinked, $by, null, [
                    'customer_id' => $customer->id,
                    'customer' => $customer->name,
                    'created' => false,
                ]);
            }

            return;
        }

        $place = trim((string) strtok((string) ($requirement['locations'] ?? ''), ',/;'));

        $lead = new Lead;
        $lead->company_id = $customer->company_id;
        $lead->created_by = $by->id;
        $lead->forceFill([
            'customer_id' => $customer->id,
            'project_id' => $customer->project_id,
            'name' => $customer->name,
            'mobile' => $customer->mobile,
            'email' => $customer->email,
            'source' => $customer->source,
            'status' => LeadStatus::Converted,
            'converted_at' => now(),
            'assigned_to' => $customer->assigned_to,
            'property_category' => $requirement['property_category'] ?? null,
            'budget_from' => $requirement['budget_from'] ?? null,
            'budget_to' => $requirement['budget_to'] ?? null,
            'preferred_location' => $place === '' ? null : mb_substr($place, 0, 150),
            'notes' => $customer->notes,
        ])->save();

        $lead->log(ActivityType::AddedFromCustomer, $by, null, ['customer_id' => $customer->id]);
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
                $assignee = $data['assigned_to'] ? User::query()->teammatesOf($by)->find((int) $data['assigned_to']) : null;
                $this->assign->handle($customer, $assignee, $by);
            }

            return $customer->refresh();
        });
    }
}
