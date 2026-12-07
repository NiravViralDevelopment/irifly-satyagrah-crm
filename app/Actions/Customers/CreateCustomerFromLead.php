<?php

namespace App\Actions\Customers;

use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Enums\PropertyCategory;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Give a lead its customer profile: create one with a first requirement from the
 * lead's details, or link the customer who already has that mobile number.
 * Does not change the lead's status (see ConvertLeadToCustomer and ChangeLeadStatus).
 */
final class CreateCustomerFromLead
{
    public function __construct(private SaveCustomer $save) {}

    /**
     * @return array{customer: Customer, created: bool, already: bool}
     */
    public function handle(Lead $lead, User $by): array
    {
        return DB::transaction(function () use ($lead, $by): array {
            if ($lead->customer_id !== null) {
                $existing = Customer::query()->where('company_id', $lead->company_id)->find($lead->customer_id);

                if ($existing !== null) {
                    return ['customer' => $existing, 'created' => false, 'already' => true];
                }
            }

            $customer = Customer::query()
                ->where('company_id', $lead->company_id)
                ->where('mobile', $lead->mobile)
                ->first();
            $created = $customer === null;

            if ($created) {
                $type = $lead->property_category === PropertyCategory::Rental ? CustomerType::Tenant : CustomerType::Buyer;

                $customer = $this->save->create(
                    [
                        'type' => $type,
                        'project_id' => $lead->project_id,
                        'name' => $lead->name,
                        'mobile' => $lead->mobile,
                        'email' => $lead->email,
                        'source' => $lead->source,
                        'notes' => $lead->notes,
                        'assigned_to' => $lead->assigned_to ?? ($by->canManageLeads() ? null : $by->id),
                    ],
                    $by,
                    CustomerActivityType::ConvertedFromLead,
                    [
                        'intent' => $type->defaultIntent(),
                        'property_category' => $lead->property_category,
                        'budget_from' => $lead->budget_from,
                        'budget_to' => $lead->budget_to,
                        'locations' => $lead->preferred_location,
                        'notes' => $lead->interested_property ? 'Interested in '.$lead->interested_property : null,
                    ],
                    ['lead_id' => $lead->id],
                );
            } else {
                $customer->log(CustomerActivityType::LeadLinked, $by, null, ['lead_id' => $lead->id, 'lead' => $lead->name]);
            }

            $lead->forceFill(['customer_id' => $customer->id])->save();
            $lead->log(ActivityType::CustomerLinked, $by, null, [
                'customer_id' => $customer->id,
                'customer' => $customer->name,
                'created' => $created,
            ]);

            return ['customer' => $customer, 'created' => $created, 'already' => false];
        });
    }
}
