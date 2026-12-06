<?php

namespace App\Actions\Customers;

use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The "Convert to customer" button: give the lead a customer profile and mark it converted.
 */
final class ConvertLeadToCustomer
{
    public function __construct(
        private CreateCustomerFromLead $create,
        private ChangeLeadStatus $changeStatus,
    ) {}

    /**
     * @return array{customer: Customer, created: bool, already: bool}
     */
    public function handle(Lead $lead, User $by): array
    {
        return DB::transaction(function () use ($lead, $by): array {
            $result = $this->create->handle($lead, $by);

            // The lead now has its customer, so this only records the status change.
            $this->changeStatus->handle($lead, LeadStatus::Converted, $by);

            return $result;
        });
    }
}
