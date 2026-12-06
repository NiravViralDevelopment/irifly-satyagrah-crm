<?php

namespace Database\Seeders;

use App\Actions\Properties\SaveProperty;
use App\Enums\AreaUnit;
use App\Enums\Facing;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\Possession;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample listings in Mumbai, Pune, Bengaluru and Hyderabad. Listings owned by the
 * sample sellers and landlords are linked to them, and sample leads that asked
 * about a listing by name are linked to it. Safe to run again.
 */
class PropertySeeder extends Seeder
{
    /**
     * name, listing, category, type, status, price (₹ lakh, or ₹ thousand a month for rent and lease),
     * area sq ft, BHK, bath, furnishing, floor/total, facing, locality, city, project, owner mobile
     */
    private const LISTINGS = [
        ['2 BHK, Skyline Heights', ListingType::Sell, PropertyCategory::Residential, PropertyType::Flat, PropertyStatus::Available, 98, 780, 2, 2, Furnishing::SemiFurnished, [9, 22], Facing::East, 'Andheri West', 'Mumbai', 'Skyline Heights', null],
        ['3 BHK, Skyline Heights', ListingType::Sell, PropertyCategory::Residential, PropertyType::Flat, PropertyStatus::Available, 148, 1180, 3, 3, Furnishing::SemiFurnished, [14, 22], Facing::NorthEast, 'Andheri West', 'Mumbai', 'Skyline Heights', null],
        ['Villa, Palm Grove', ListingType::Sell, PropertyCategory::Luxury, PropertyType::Villa, PropertyStatus::Available, 265, 3400, 4, 5, Furnishing::FullyFurnished, null, Facing::West, 'Lonavala', 'Pune', 'Palm Grove', null],
        ['Office space, Trade Centre', ListingType::Sell, PropertyCategory::Commercial, PropertyType::OfficeSpace, PropertyStatus::Available, 320, 2100, null, 2, Furnishing::FullyFurnished, [6, 14], null, 'BKC', 'Mumbai', 'Trade Centre', null],
        ['Shop, Market Square', ListingType::Sell, PropertyCategory::Commercial, PropertyType::Shop, PropertyStatus::Booked, 78, 420, null, 1, null, [0, 4], Facing::South, 'Thane West', 'Thane', 'Market Square', null],
        ['Residential plot, Green Acres', ListingType::Sell, PropertyCategory::PlotLand, PropertyType::ResidentialPlot, PropertyStatus::Available, 55, 2400, null, null, null, null, Facing::East, 'Panvel', 'Navi Mumbai', 'Green Acres', null],
        ['2 BHK on rent', ListingType::Rent, PropertyCategory::Rental, PropertyType::Flat, PropertyStatus::Available, 62, 850, 2, 2, Furnishing::FullyFurnished, [5, 12], Facing::North, 'Powai', 'Mumbai', 'Hiranandani Gardens', null],
        ['Warehouse, Bhiwandi Logistics Park', ListingType::Lease, PropertyCategory::Industrial, PropertyType::Warehouse, PropertyStatus::Available, 450, 18000, null, 2, null, null, null, 'Bhiwandi', 'Thane', 'Bhiwandi Logistics Park', null],
        ['Farmhouse land', ListingType::Sell, PropertyCategory::AgriculturalLand, PropertyType::Farmhouse, PropertyStatus::Available, 120, 21780, 3, 3, Furnishing::Unfurnished, null, null, 'Karjat', 'Raigad', null, null],
        ['4 BHK penthouse, Lakeview', ListingType::Sell, PropertyCategory::Luxury, PropertyType::Penthouse, PropertyStatus::Available, 540, 3100, 4, 5, Furnishing::FullyFurnished, [32, 32], Facing::East, 'Powai', 'Mumbai', 'Lakeview Towers', null],
        ['Baner 2 BHK, Silver Oak', ListingType::Sell, PropertyCategory::Residential, PropertyType::Flat, PropertyStatus::Available, 95, 920, 2, 2, Furnishing::SemiFurnished, [7, 14], Facing::East, 'Baner', 'Pune', 'Silver Oak', '9930022871'],
        ['Thane West 3 BHK, Hill View', ListingType::Rent, PropertyCategory::Rental, PropertyType::Flat, PropertyStatus::Available, 65, 1250, 3, 3, Furnishing::SemiFurnished, [11, 18], Facing::NorthEast, 'Thane West', 'Thane', 'Hill View', '9811122233'],
        ['Shop 14, Station Road', ListingType::Sell, PropertyCategory::Commercial, PropertyType::Shop, PropertyStatus::Available, 120, 380, null, 1, null, [0, 3], Facing::West, 'Thane West', 'Thane', null, '9844455566'],
        ['Hinjewadi office, Tech Park', ListingType::Lease, PropertyCategory::Commercial, PropertyType::OfficeSpace, PropertyStatus::Available, 180, 2200, null, 2, Furnishing::FullyFurnished, [3, 8], null, 'Hinjewadi', 'Pune', 'Tech Park One', '9888899900'],
        ['Whitefield office, ORR', ListingType::Sell, PropertyCategory::Commercial, PropertyType::OfficeSpace, PropertyStatus::Available, 210, 1600, null, 2, Furnishing::SemiFurnished, [4, 10], null, 'Whitefield', 'Bengaluru', 'Prestige Tech Square', null],
        ['Gachibowli villa, Lake Ridge', ListingType::Sell, PropertyCategory::Residential, PropertyType::Villa, PropertyStatus::Available, 285, 3200, 4, 4, Furnishing::SemiFurnished, null, Facing::East, 'Gachibowli', 'Hyderabad', 'Lake Ridge', null],
        ['Chandivali 2 BHK on rent', ListingType::Rent, PropertyCategory::Rental, PropertyType::Flat, PropertyStatus::Rented, 58, 780, 2, 2, Furnishing::SemiFurnished, [8, 16], Facing::South, 'Chandivali', 'Mumbai', 'Nahar Amrit Shakti', null],
        ['Worli 4 BHK, Sea Breeze', ListingType::Sell, PropertyCategory::Luxury, PropertyType::Flat, PropertyStatus::Sold, 720, 2900, 4, 5, Furnishing::FullyFurnished, [41, 60], Facing::West, 'Worli', 'Mumbai', 'Sea Breeze', null],
    ];

    /**
     * @param  list<User>  $agents
     */
    public function run(Company $company, User $owner, array $agents, SaveProperty $save): void
    {
        foreach (self::LISTINGS as $i => [$name, $listing, $category, $type, $status, $price, $area, $bhk, $bath, $furnishing, $floors, $facing, $locality, $city, $project, $ownerMobile]) {
            $exists = Property::withoutGlobalScopes()->where('company_id', $company->id)
                ->where('name', $name)->where('locality', $locality)->whereNull('deleted_at')->exists();

            if ($exists) {
                continue;
            }

            $customer = $ownerMobile === null ? null : Customer::withoutGlobalScopes()
                ->where('company_id', $company->id)->where('mobile', '+91'.$ownerMobile)->whereNull('deleted_at')->first();
            $agent = $agents === [] ? $owner : $agents[$i % count($agents)];
            $monthly = $listing !== ListingType::Sell;

            $property = $save->create([
                'name' => $name,
                'listing_type' => $listing,
                'property_category' => $category,
                'property_type' => $type,
                'status' => $status->value,
                'price' => ($monthly ? $price * 1_000 : $price * 1_00_000) * 100,
                'price_negotiable' => $i % 3 === 0,
                'deposit' => $monthly ? $price * 1_000 * 6 * 100 : null,
                'area' => $area,
                'area_unit' => AreaUnit::SqFt,
                'bedrooms' => $bhk,
                'bathrooms' => $bath,
                'furnishing' => $furnishing,
                'parking' => $bhk === null ? null : min(2, max(1, $bhk - 1)),
                'floor' => $floors[0] ?? null,
                'total_floors' => $floors[1] ?? null,
                'facing' => $facing,
                'possession' => $i % 5 === 4 ? Possession::UnderConstruction : Possession::Ready,
                'available_from' => $monthly ? now()->addDays(10 + $i)->format('Y-m-d') : null,
                'rera_number' => $type === PropertyType::Flat && ! $monthly ? 'P5180001'.str_pad((string) (2300 + $i), 4, '0', STR_PAD_LEFT) : null,
                'project_name' => $project,
                'locality' => $locality,
                'city' => $city,
                'description' => self::description($name, $locality, $furnishing),
                'owner_customer_id' => $customer?->id,
                'assigned_to' => $agent->id,
            ], $owner);

            // Leads that asked about this listing by name.
            Lead::withoutGlobalScopes()->where('company_id', $company->id)
                ->where('interested_property', $name)->whereNull('property_id')
                ->update(['property_id' => $property->id]);
        }
    }

    private static function description(string $name, string $locality, ?Furnishing $furnishing): string
    {
        $furnished = $furnishing ? ' '.$furnishing->label().'.' : '';

        return "{$name} in {$locality}.{$furnished} Close to schools, hospitals and the main road. Visits on weekdays after 11 am and on weekends by appointment.";
    }
}
