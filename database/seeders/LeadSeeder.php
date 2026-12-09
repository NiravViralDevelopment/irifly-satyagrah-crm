<?php

namespace Database\Seeders;

use App\Enums\ActivityType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;

class LeadSeeder extends Seeder
{
    private const NAMES = [
        'Rohan Mehta', 'Priya Nair', 'Imran Shaikh', 'Kavya Reddy', 'Aditya Joshi', 'Meera Iyer', 'Sandeep Gupta',
        'Fatima Khan', 'Rahul Verma', 'Ananya Das', 'Karan Malhotra', 'Neha Kulkarni', 'Vivek Pillai', 'Pooja Desai',
        'Arjun Bhatia', 'Sana Qureshi', 'Manish Agarwal', 'Ritika Sen', 'Harsh Patel', 'Divya Menon', 'Nikhil Rao',
        'Shreya Ghosh', 'Amit Chauhan', 'Lakshmi Narayanan', 'Farhan Ali', 'Tanvi Shah', 'Gaurav Saxena', 'Isha Kapoor',
        'Deepak Yadav', 'Swati Mishra', 'Yusuf Merchant', 'Aishwarya Pai', 'Rajesh Nambiar', 'Komal Jain', 'Siddharth Bose',
        'Bhavna Thakkar', 'Varun Sinha', 'Nandini Hegde', 'Prakash Shetty', 'Zoya Siddiqui', 'Ashok Pandey', 'Rhea Fernandes',
        'Suresh Babu', 'Anjali Tiwari', 'Kunal Arora', 'Priyanka Dutta', 'Mohit Bansal', 'Geeta Rawat', 'Abhishek Kumar',
        'Sneha Kamath', 'Tarun Gill', 'Madhuri Patil', 'Omkar Sawant', 'Ayesha Sheikh', 'Pranav Iyer', 'Juhi Chawla',
        'Rakesh Sharma', 'Lata Krishnan', 'Vikas Dubey', 'Mitali Bhosale',
    ];

    private const PROPERTIES = [
        ['2 BHK, Skyline Heights', 'Andheri West', PropertyCategory::Residential, 85, 110],
        ['3 BHK, Skyline Heights', 'Andheri West', PropertyCategory::Residential, 130, 160],
        ['Villa, Palm Grove', 'Lonavala', PropertyCategory::Luxury, 210, 280],
        ['Office space, Trade Centre', 'BKC', PropertyCategory::Commercial, 250, 400],
        ['Shop, Market Square', 'Thane West', PropertyCategory::Commercial, 60, 90],
        ['Residential plot, Green Acres', 'Panvel', PropertyCategory::PlotLand, 40, 70],
        ['2 BHK on rent', 'Powai', PropertyCategory::Rental, 0, 1],
        ['Warehouse, Bhiwandi Logistics Park', 'Bhiwandi', PropertyCategory::Industrial, 300, 500],
        ['Farmhouse land', 'Karjat', PropertyCategory::AgriculturalLand, 80, 150],
        ['4 BHK penthouse, Lakeview', 'Powai', PropertyCategory::Luxury, 450, 600],
    ];

    /**
     * @param  list<User>  $agents
     */
    public function run(Company $company, User $owner, array $agents): void
    {
        $statuses = [
            LeadStatus::New, LeadStatus::New, LeadStatus::New, LeadStatus::Contacted, LeadStatus::Contacted,
            LeadStatus::Interested, LeadStatus::Interested, LeadStatus::SiteVisit, LeadStatus::Negotiation,
            LeadStatus::Converted, LeadStatus::Lost,
        ];

        foreach (self::NAMES as $i => $name) {
            [$property, $location, $category, $from, $to] = self::PROPERTIES[$i % count(self::PROPERTIES)];
            $status = $statuses[$i % count($statuses)];
            $agent = $i % 7 === 0 ? null : $agents[$i % count($agents)];
            $created = now()->subDays(($i * 3) % 45)->subHours($i % 9);
            $rental = $category === PropertyCategory::Rental;

            $followUp = match (true) {
                $status->isClosed() => null,
                $i % 5 === 0 => now()->subDays(1 + $i % 3)->setTime(11, 0),
                $i % 5 === 1 => now()->setTime(16, 30),
                $i % 5 === 4 => null,
                default => now()->addDays(1 + $i % 6)->setTime(10 + $i % 7, 0),
            };

            // Built by hand, not with the factory: production installs have
            // no Faker, and this seeder also fills the live demo group.
            $lead = new Lead;
            $lead->forceFill([
                'company_id' => $company->id,
                'name' => $name,
                'mobile' => '+91'.(9_800_000_000 + $i * 7_919_311 % 199_999_999),
                'email' => $i % 3 === 0 ? null : strtolower(str_replace(' ', '.', $name)).'@example.in',
                'interested_property' => $property,
                'budget_from' => $rental ? 45_000_00 : $from * 1_00_000_00,
                'budget_to' => $rental ? 60_000_00 : $to * 1_00_000_00,
                'preferred_location' => $location,
                'property_category' => $category,
                'source' => LeadSource::cases()[$i % count(LeadSource::cases())],
                'status' => $status,
                'assigned_to' => $agent?->id,
                'created_by' => $owner->id,
                'next_follow_up_at' => $followUp?->utc(),
                'notes' => $i % 4 === 0 ? 'Prefers east-facing units. Home loan pre-approved.' : null,
                'converted_at' => $status === LeadStatus::Converted ? $created->copy()->addDays(10) : null,
                'lost_reason' => $status === LeadStatus::Lost ? 'Bought a resale flat elsewhere' : null,
                'created_at' => $created,
                'updated_at' => $created,
            ])->save();

            $lead->activities()->create(['company_id' => $company->id, 'user_id' => $owner->id, 'type' => ActivityType::Created, 'created_at' => $created]);

            if ($agent) {
                $lead->activities()->create(['company_id' => $company->id, 'user_id' => $owner->id, 'type' => ActivityType::Assigned, 'meta' => ['to' => $agent->name, 'to_id' => $agent->id], 'created_at' => $created->copy()->addMinutes(5)]);
            }

            if ($status !== LeadStatus::New) {
                $lead->activities()->create(['company_id' => $company->id, 'user_id' => $agent->id ?? $owner->id, 'type' => ActivityType::Call, 'body' => 'Spoke for 5 minutes. Shared project details and price range.', 'created_at' => $created->copy()->addDay()]);
                $lead->activities()->create(['company_id' => $company->id, 'user_id' => $agent->id ?? $owner->id, 'type' => ActivityType::StatusChanged, 'meta' => ['from' => 'new', 'to' => $status->value], 'body' => $status === LeadStatus::Lost ? 'Bought a resale flat elsewhere' : null, 'created_at' => $created->copy()->addDays(2)]);
            }
        }
    }
}
