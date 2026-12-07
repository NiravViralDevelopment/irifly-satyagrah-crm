<?php

namespace App\Actions\Properties;

use App\Enums\CustomerActivityType;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyStatus;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;

/**
 * Change a listing's status. Booked, sold and rented listings record the customer
 * who took them, shown on the listing and on the customer's page; going back to
 * available or withdrawn clears it.
 */
final class ChangePropertyStatus
{
    public function handle(Property $property, PropertyStatus $status, User $by, ?string $note = null, ?Customer $customer = null): Property
    {
        $from = $property->status;
        $customer = $status->needsCustomer() ? $customer : null;
        $sameCustomer = $property->deal_customer_id === $customer?->id;

        if ($from === $status && $sameCustomer) {
            return $property;
        }

        $property->status = $status;
        $property->deal_customer_id = $customer?->id;
        $property->deal_at = $customer === null ? null : ($sameCustomer ? $property->deal_at : now());
        $property->save();

        $property->log(PropertyActivityType::StatusChanged, $by, $note, [
            'from' => $from?->value,
            'to' => $status->value,
            'customer_id' => $customer?->id,
            'customer' => $customer?->name,
        ]);

        if ($customer !== null) {
            $customer->log(CustomerActivityType::PropertyDeal, $by, $note, [
                'label' => $status->customerLabel() === 'Booked by' ? 'Booked' : ($status === PropertyStatus::Sold ? 'Bought' : 'Rented'),
                'property_id' => $property->id,
                'property' => $property->name,
                'status' => $status->value,
            ]);
        }

        return $property;
    }
}
