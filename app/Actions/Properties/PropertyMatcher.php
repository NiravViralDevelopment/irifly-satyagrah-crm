<?php

namespace App\Actions\Properties;

use App\Enums\ListingType;
use App\Enums\PropertyStatus;
use App\Enums\RequirementIntent;
use App\Enums\RequirementStatus;
use App\Models\Customer;
use App\Models\CustomerRequirement;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Matches available listings with customers' open requirements, both ways, by
 * the same rules: buyers see listings for sale and renters see listings for rent
 * or lease; type or category, BHK, budget (with 10% room above), minimum area,
 * and at least one of the customer's preferred locations.
 */
final class PropertyMatcher
{
    private const CANDIDATES = 500;

    /** Budgets stretch this far above the customer's upper limit. */
    private const BUDGET_STRETCH = 1.10;

    /**
     * Listings for one requirement, best first.
     *
     * @return Collection<int, array{property: Property, reasons: list<string>}>
     */
    public function forRequirement(CustomerRequirement $requirement, int $limit = 5): Collection
    {
        $listings = match ($requirement->intent) {
            RequirementIntent::Buy => [ListingType::Sell],
            RequirementIntent::Rent => [ListingType::Rent, ListingType::Lease],
            default => [],
        };

        if ($listings === []) {
            return collect();
        }

        return Property::query()
            ->where('company_id', $requirement->company_id)
            ->when(Auth::user(), fn ($q, User $user) => $q->visibleTo($user))
            ->where('status', PropertyStatus::Available)
            ->whereIn('listing_type', $listings)
            ->when($requirement->property_type, fn ($q, $t) => $q->where('property_type', $t))
            ->with('cover')
            ->latest()
            ->limit(self::CANDIDATES)
            ->get()
            ->map(fn (Property $p): ?array => ($reasons = self::fits($p, $requirement)) === null ? null : ['property' => $p, 'reasons' => $reasons])
            ->filter()
            ->sortByDesc(fn (array $m): int => count($m['reasons']))
            ->take($limit)
            ->values();
    }

    /**
     * Customers with an open requirement this listing fits, best first, limited to customers the user may see.
     *
     * @return Collection<int, array{requirement: CustomerRequirement, customer: Customer, reasons: list<string>}>
     */
    public function forProperty(Property $property, User $user, int $limit = 10): Collection
    {
        if ($property->status !== PropertyStatus::Available) {
            return collect();
        }

        return CustomerRequirement::query()
            ->where('company_id', $property->company_id)
            ->where('status', RequirementStatus::Active)
            ->where('intent', $property->listing_type->matchingIntent())
            ->where(fn ($q) => $q->whereNull('property_type')->orWhere('property_type', $property->property_type))
            ->whereHas('customer', fn ($q) => $q->visibleTo($user))
            ->with('customer.assignee')
            ->latest()
            ->limit(self::CANDIDATES)
            ->get()
            ->map(fn (CustomerRequirement $r): ?array => ($reasons = self::fits($property, $r)) === null || $r->customer === null
                ? null
                : ['requirement' => $r, 'customer' => $r->customer, 'reasons' => $reasons])
            ->filter()
            ->sortByDesc(fn (array $m): int => count($m['reasons']))
            ->unique(fn (array $m): int => $m['customer']->id)
            ->take($limit)
            ->values();
    }

    /**
     * Why this listing fits this requirement, or null when it does not.
     *
     * @return list<string>|null
     */
    public static function fits(Property $p, CustomerRequirement $r): ?array
    {
        $reasons = [];

        if ($r->property_type !== null) {
            if ($r->property_type !== $p->property_type) {
                return null;
            }

            $reasons[] = $p->property_type->label();
        } elseif ($r->property_category !== null) {
            if ($r->property_category !== $p->property_category) {
                return null;
            }

            $reasons[] = $p->property_category->label();
        }

        if ($r->bedrooms !== null) {
            $fitsBhk = $r->bedrooms >= 6 ? ($p->bedrooms ?? 0) >= 6 : $p->bedrooms === $r->bedrooms;

            if (! $fitsBhk) {
                return null;
            }

            $reasons[] = "{$p->bedrooms} BHK";
        }

        // A unit added without a price yet is shown, but not judged on budget.
        if ($p->price === 0) {
            $reasons[] = 'Price not set';
        } else {
            if ($r->budget_to !== null && $p->price > $r->budget_to * self::BUDGET_STRETCH) {
                return null;
            }

            if ($r->budget_from !== null && $r->budget_to === null && $p->price < $r->budget_from * 0.7) {
                return null;
            }

            if ($r->budget_to !== null || $r->budget_from !== null) {
                $reasons[] = $r->budget_to !== null && $p->price > $r->budget_to ? 'Slightly above budget' : 'Within budget';
            }
        }

        if ($r->area_from !== null && $p->area_sq_ft !== null && $p->area_sq_ft < $r->area_from * 0.9) {
            return null;
        }

        $wanted = self::places($r->locations);

        if ($wanted !== []) {
            $haystack = mb_strtolower(implode(' ', array_filter([$p->locality, $p->city, $p->project_name, $p->address])));
            $hit = collect($wanted)->first(fn (string $place): bool => str_contains($haystack, $place));

            if ($hit === null) {
                return null;
            }

            $reasons[] = 'In '.$p->locality;
        }

        return $reasons;
    }

    /**
     * "Andheri West, Powai / Chandivali" -> ["andheri west", "powai", "chandivali"]
     *
     * @return list<string>
     */
    private static function places(?string $locations): array
    {
        if ($locations === null) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn (string $s): string => mb_strtolower(trim($s)), preg_split('/[,\/;]|\band\b/i', $locations) ?: []),
            fn (string $s): bool => mb_strlen($s) >= 3,
        ));
    }
}
