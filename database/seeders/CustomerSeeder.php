<?php

namespace Database\Seeders;

use App\Actions\Customers\SaveRequirement;
use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PreferredContact;
use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Enums\RequirementStatus;
use App\Enums\RequirementTimeline;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample customers: profiles for the converted leads, plus sellers, investors,
 * tenants and landlords who came in other ways. Safe to run again: leads that
 * already have a customer and mobile numbers already in use are skipped.
 */
class CustomerSeeder extends Seeder
{
    /** name, mobile, type, city, occupation, intent, category, property type, BHK, from lakh, to lakh, locations, timeline */
    private const PEOPLE = [
        ['Meena Shah', '9930022871', CustomerType::Seller, 'Pune', 'Retired teacher', RequirementIntent::Sell, PropertyCategory::Residential, PropertyType::Flat, 2, 95, 95, 'Baner', null],
        ['Harish Menon', '9833344455', CustomerType::Investor, 'Bengaluru', 'IT consultant', RequirementIntent::Buy, PropertyCategory::Commercial, PropertyType::OfficeSpace, null, 150, 250, 'Whitefield, Outer Ring Road', RequirementTimeline::SixMonths],
        ['Gurpreet Singh', '9876501234', CustomerType::Investor, 'Mumbai', 'Business owner', RequirementIntent::Buy, PropertyCategory::PlotLand, PropertyType::ResidentialPlot, null, 40, 80, 'Panvel, Karjat', RequirementTimeline::Year],
        ['Ananya Das', '9822233344', CustomerType::Tenant, 'Mumbai', 'Product manager', RequirementIntent::Rent, PropertyCategory::Rental, PropertyType::Flat, 2, 0.55, 0.7, 'Powai, Chandivali', RequirementTimeline::Immediate],
        ['Ramesh Kulkarni', '9811122233', CustomerType::Landlord, 'Thane', 'Chartered accountant', RequirementIntent::RentOut, PropertyCategory::Rental, PropertyType::Flat, 3, 0.65, 0.65, 'Thane West', null],
        ['Nisha Agarwal', '9844455566', CustomerType::Seller, 'Mumbai', null, RequirementIntent::Sell, PropertyCategory::Commercial, PropertyType::Shop, null, 120, 120, 'Thane West', RequirementTimeline::ThreeMonths],
        ['Victor D\'Souza', '9855566677', CustomerType::Buyer, 'Mumbai', 'Architect', RequirementIntent::Buy, PropertyCategory::Luxury, PropertyType::Penthouse, 4, 450, 600, 'Powai, Worli', RequirementTimeline::SixMonths],
        ['Sunita Reddy', '9866677788', CustomerType::Buyer, 'Hyderabad', 'Doctor', RequirementIntent::Buy, PropertyCategory::Residential, PropertyType::Villa, 4, 210, 300, 'Gachibowli', RequirementTimeline::ThreeMonths],
        ['Aarav Malhotra', '9877788899', CustomerType::Investor, 'Mumbai', 'Investment banker', RequirementIntent::Buy, PropertyCategory::Industrial, PropertyType::Warehouse, null, 300, 500, 'Bhiwandi', RequirementTimeline::Year],
        ['Pallavi Joshi', '9888899900', CustomerType::Landlord, 'Pune', null, RequirementIntent::RentOut, PropertyCategory::Commercial, PropertyType::OfficeSpace, null, 1.8, 1.8, 'Hinjewadi', null],
    ];

    /**
     * @param  list<User>  $agents
     */
    public function run(Company $company, User $owner, array $agents, SaveRequirement $requirements): void
    {
        // Profiles for the converted sample leads.
        $taken = fn (string $mobile): bool => Customer::withoutGlobalScopes()
            ->where('company_id', $company->id)->where('mobile', $mobile)->whereNull('deleted_at')->exists();

        Lead::withoutGlobalScopes()->where('company_id', $company->id)->whereNull('deleted_at')
            ->where('status', LeadStatus::Converted)->whereNull('customer_id')->get()
            ->reject(fn (Lead $lead): bool => $taken($lead->mobile))
            ->each(function (Lead $lead) use ($company, $owner, $requirements): void {
                $customer = $this->customer($company, $owner, [
                    'type' => $lead->property_category === PropertyCategory::Rental ? CustomerType::Tenant : CustomerType::Buyer,
                    'name' => $lead->name,
                    'mobile' => $lead->mobile,
                    'email' => $lead->email,
                    'source' => $lead->source,
                    'assigned_to' => $lead->assigned_to,
                    'created_at' => $lead->converted_at ?? $lead->updated_at,
                ], CustomerActivityType::ConvertedFromLead, ['lead_id' => $lead->id]);

                $lead->forceFill(['customer_id' => $customer->id])->save();

                $requirements->create($customer, [
                    'intent' => $customer->type->defaultIntent(),
                    'property_category' => $lead->property_category,
                    'budget_from' => $lead->budget_from,
                    'budget_to' => $lead->budget_to,
                    'locations' => $lead->preferred_location,
                    'notes' => $lead->interested_property ? 'Interested in '.$lead->interested_property : null,
                    'status' => RequirementStatus::Fulfilled,
                ], $owner, log: false);
            });

        foreach (self::PEOPLE as $i => [$name, $mobile, $type, $city, $occupation, $intent, $category, $propertyType, $bhk, $from, $to, $locations, $timeline]) {
            if ($taken('+91'.$mobile)) {
                continue;
            }

            $agent = $i % 4 === 0 ? null : $agents[$i % count($agents)];

            $customer = $this->customer($company, $owner, [
                'type' => $type,
                'name' => $name,
                'mobile' => '+91'.$mobile,
                'email' => $i % 3 === 0 ? null : strtolower(str_replace([' ', '\''], ['.', ''], $name)).'@example.in',
                'preferred_contact' => [PreferredContact::Call, PreferredContact::WhatsApp, PreferredContact::Email][$i % 3],
                'city' => $city,
                'occupation' => $occupation,
                'source' => [LeadSource::Referral, LeadSource::WalkIn, LeadSource::PropertyPortal, LeadSource::Website][$i % 4],
                'assigned_to' => $agent?->id,
                'created_at' => now()->subDays(5 + $i * 4),
                'last_contacted_at' => $i % 2 === 0 ? now()->subDays($i + 1) : null,
            ]);

            $requirements->create($customer, [
                'intent' => $intent,
                'property_category' => $category,
                'property_type' => $propertyType,
                'bedrooms' => $bhk,
                'budget_from' => (int) round($from * 1_00_000 * 100),
                'budget_to' => (int) round($to * 1_00_000 * 100),
                'locations' => $locations,
                'timeline' => $timeline,
                'loan_required' => $intent === RequirementIntent::Buy ? $i % 2 === 0 : null,
            ], $owner);

            if ($i % 3 === 1) {
                $customer->log(CustomerActivityType::Call, $agent ?? $owner, 'Shared three options on WhatsApp. Will visit on Saturday.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $meta
     */
    private function customer(Company $company, User $owner, array $attributes, CustomerActivityType $how = CustomerActivityType::Created, array $meta = []): Customer
    {
        $customer = new Customer;
        $customer->company_id = $company->id;
        $customer->created_by = $owner->id;
        $customer->forceFill($attributes)->save();
        $customer->log($how, $owner, null, $meta);

        return $customer;
    }
}
