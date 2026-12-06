<?php

namespace App\Actions\Inquiries;

use App\Actions\Customers\SaveRequirement;
use App\Enums\InquiryActivityType;
use App\Models\Customer;
use App\Models\CustomerRequirement;
use App\Models\Inquiry;
use App\Models\User;
use InvalidArgumentException;

/** Keep what the inquiry asked for as a requirement on the customer's profile. */
final class SaveInquiryAsRequirement
{
    public function __construct(private SaveRequirement $save) {}

    public function handle(Inquiry $inquiry, User $by): CustomerRequirement
    {
        $customer = $inquiry->customer_id ? Customer::query()->find($inquiry->customer_id) : null;

        if ($customer === null || $inquiry->intent === null) {
            throw new InvalidArgumentException('The inquiry needs a customer and what they want before it can be saved as a requirement.');
        }

        $requirement = $this->save->create($customer, [
            'intent' => $inquiry->intent,
            'property_category' => $inquiry->property_category,
            'property_type' => $inquiry->property_type,
            'bedrooms' => $inquiry->bedrooms,
            'budget_from' => $inquiry->budget_from,
            'budget_to' => $inquiry->budget_to,
            'locations' => $inquiry->locations,
            'notes' => "From inquiry {$inquiry->reference}",
        ], $by);

        $inquiry->log(InquiryActivityType::RequirementSaved, $by, null, ['requirement_id' => $requirement->id]);

        return $requirement;
    }
}
