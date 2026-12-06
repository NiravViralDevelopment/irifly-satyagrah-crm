<?php

namespace Database\Seeders;

use App\Actions\Inquiries\RecordInquiry;
use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample inquiries: some from people already in the CRM (linked to their lead or
 * customer), some from new people (which creates leads), across channels, with
 * realistic reply times. Safe to run again.
 */
class InquirySeeder extends Seeder
{
    /** name, mobile (null = an existing person), channel, hours ago, reply minutes (null = waiting), status, message, listing name, intent, type, BHK, budget to (₹ lakh), locations */
    private const INQUIRIES = [
        ['Akash Bhargava', '9711002233', LeadSource::PropertyPortal, 1, null, InquiryStatus::New, 'Is the 3 BHK at Skyline Heights still available? Looking to visit this weekend.', '3 BHK, Skyline Heights', RequirementIntent::Buy, PropertyType::Flat, 3, 155, 'Andheri West'],
        ['Nupur Saxena', '9722113344', LeadSource::Website, 3, null, InquiryStatus::New, 'Need a 2 BHK on rent near Powai lake, budget around 60k.', null, RequirementIntent::Rent, PropertyType::Flat, 2, 0.65, 'Powai, Chandivali'],
        ['Rajiv Khanna', '9733224455', LeadSource::PhoneCall, 26, null, InquiryStatus::New, 'Called about office space for 30 people in Hinjewadi.', 'Hinjewadi office, Tech Park', RequirementIntent::Rent, PropertyType::OfficeSpace, null, 2, 'Hinjewadi'],
        ['Simran Kaur', '9744335566', LeadSource::Facebook, 30, 12, InquiryStatus::InProgress, 'Interested in villas around 3 Cr in Hyderabad.', null, RequirementIntent::Buy, PropertyType::Villa, 4, 300, 'Gachibowli, Kokapet'],
        ['Deepa Raman', '9755446677', LeadSource::WhatsApp, 50, 25, InquiryStatus::InProgress, 'Sent a message about the penthouse. Wants the floor plan and maintenance charges.', '4 BHK penthouse, Lakeview', RequirementIntent::Buy, PropertyType::Penthouse, 4, 560, 'Powai'],
        ['Manoj Tiwari', '9766557788', LeadSource::WalkIn, 72, 5, InquiryStatus::Resolved, 'Walked in asking about the shop on Station Road. Shared the price and booked a visit.', 'Shop 14, Station Road', RequirementIntent::Buy, PropertyType::Shop, null, 125, 'Thane West'],
        ['Tara Fernandes', '9777668899', LeadSource::PropertyPortal, 96, 180, InquiryStatus::NotInterested, 'Wanted a plot under 40 lakh.', 'Residential plot, Green Acres', RequirementIntent::Buy, PropertyType::ResidentialPlot, null, 40, 'Panvel'],
        ['Unknown caller', '9788779900', LeadSource::PhoneCall, 120, null, InquiryStatus::Invalid, 'Wrong number, was looking for a hospital.', null, null, null, null, null, null],
        ['Harish Menon', null, LeadSource::Email, 8, 45, InquiryStatus::InProgress, 'Asked for more office options on the Outer Ring Road under 2.5 Cr.', 'Whitefield office, ORR', RequirementIntent::Buy, PropertyType::OfficeSpace, null, 250, 'Whitefield'],
        ['Victor D\'Souza', null, LeadSource::PhoneCall, 20, 8, InquiryStatus::InProgress, 'Asked if the Sea Breeze 4 BHK owner would consider another offer.', null, RequirementIntent::Buy, PropertyType::Flat, 4, 650, 'Worli'],
    ];

    /**
     * @param  list<User>  $agents
     */
    public function run(Company $company, User $owner, array $agents, RecordInquiry $record): void
    {
        $customers = Customer::withoutGlobalScopes()->where('company_id', $company->id)->whereNull('deleted_at')->get()->keyBy('name');
        $leadsToReuse = Lead::withoutGlobalScopes()->where('company_id', $company->id)->whereNull('deleted_at')
            ->whereNull('customer_id')->where('status', 'interested')->limit(2)->get();

        $rows = self::INQUIRIES;

        // Two repeat inquiries from people who are already leads.
        foreach ($leadsToReuse as $k => $lead) {
            $rows[] = [$lead->name, substr($lead->mobile, 3), LeadSource::WhatsApp, 5 + $k * 30, $k === 0 ? null : 18,
                $k === 0 ? InquiryStatus::New : InquiryStatus::InProgress, 'Following up: any update on the options you mentioned?',
                $lead->interested_property, RequirementIntent::Buy, null, null, null, $lead->preferred_location];
        }

        foreach ($rows as $i => [$name, $mobile, $channel, $hoursAgo, $replyMinutes, $status, $message, $listingName, $intent, $type, $bhk, $budgetTo, $locations]) {
            $mobile ??= isset($customers[$name]) ? substr($customers[$name]->mobile, 3) : null;

            if ($mobile === null) {
                continue;
            }

            $exists = Inquiry::withoutGlobalScopes()->where('company_id', $company->id)
                ->where('mobile', '+91'.$mobile)->where('message', $message)->exists();

            if ($exists) {
                continue;
            }

            $listing = $listingName ? Property::withoutGlobalScopes()->where('company_id', $company->id)->where('name', $listingName)->first() : null;
            $receivedAt = now()->subHours($hoursAgo)->subMinutes(($i * 7) % 50);
            $agent = $agents === [] ? $owner : $agents[$i % count($agents)];

            ['inquiry' => $inquiry] = $record->handle([
                'name' => $name,
                'mobile' => '+91'.$mobile,
                'email' => null,
                'channel' => $channel->value,
                'received_at' => $receivedAt,
                'message' => $message,
                'property_id' => $listing?->id,
                'intent' => $intent?->value,
                'property_type' => $type?->value,
                'property_category' => $listing?->property_category?->value,
                'bedrooms' => $bhk,
                'budget_to' => $budgetTo === null ? null : (int) round($budgetTo * 1_00_000 * 100),
                'locations' => $locations,
                'status' => $status->value,
                'assigned_to' => $i % 5 === 0 ? null : $agent->id,
            ], $owner);

            $inquiry->forceFill([
                'responded_at' => $replyMinutes === null ? null : $receivedAt->copy()->addMinutes($replyMinutes),
                'closed_at' => $status->isOpen() ? null : $receivedAt->copy()->addMinutes(($replyMinutes ?? 30) + 60),
            ])->save();
        }
    }
}
