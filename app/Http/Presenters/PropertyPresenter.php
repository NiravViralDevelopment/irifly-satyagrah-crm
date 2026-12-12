<?php

namespace App\Http\Presenters;

use App\Enums\AreaUnit;
use App\Enums\Facing;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\Possession;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\CustomerRequirement;
use App\Models\Property;
use App\Models\PropertyActivity;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Support\ProjectNames;

/**
 * Shapes listings for the React pages (resources/js/types/crm.ts).
 * Money in paise, area as a decimal string in its own unit, dates as ISO 8601.
 */
final class PropertyPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Property $p): array
    {
        $cover = $p->relationLoaded('cover') ? $p->cover : null;

        return [
            'id' => $p->id,
            'reference' => $p->reference,
            'name' => $p->name,
            'unitNumber' => $p->unit_number,
            'project' => ProjectNames::ref($p->project_id),
            'listingType' => [
                'value' => $p->listing_type->value,
                'label' => $p->listing_type->label(),
                'monthly' => $p->listing_type->isMonthly(),
            ],
            'category' => ['value' => $p->property_category->value, 'label' => $p->property_category->label()],
            'propertyType' => ['value' => $p->property_type->value, 'label' => $p->property_type->label()],
            'status' => ['value' => $p->status->value, 'label' => $p->status->label(), 'tone' => $p->status->tone()],
            'price' => $p->price,
            'priceNegotiable' => $p->price_negotiable,
            'area' => $p->area,
            'areaUnit' => ['value' => $p->area_unit->value, 'label' => $p->area_unit->label()],
            'bedrooms' => $p->bedrooms,
            'bathrooms' => $p->bathrooms,
            'furnishing' => $p->furnishing ? ['value' => $p->furnishing->value, 'label' => $p->furnishing->label()] : null,
            'projectName' => $p->project_name,
            'locality' => $p->locality,
            'city' => $p->city,
            'dealCustomer' => $p->relationLoaded('dealCustomer') && $p->dealCustomer ? [
                'id' => $p->dealCustomer->id,
                'name' => $p->dealCustomer->name,
                'label' => $p->status->customerLabel(),
            ] : null,
            'cover' => $cover ? self::image($cover) : null,
            'photoCount' => (int) ($p->images_count ?? 0),
            'assignee' => $p->assignee ? LeadPresenter::agent($p->assignee) : null,
            'createdAt' => $p->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Property $p): array
    {
        return [
            ...self::summary($p),
            'deposit' => $p->deposit,
            'parking' => $p->parking,
            'floor' => $p->floor,
            'totalFloors' => $p->total_floors,
            'facing' => $p->facing ? ['value' => $p->facing->value, 'label' => $p->facing->label()] : null,
            'possession' => $p->possession ? ['value' => $p->possession->value, 'label' => $p->possession->label()] : null,
            'availableFrom' => $p->available_from?->format('Y-m-d'),
            'reraNumber' => $p->rera_number,
            'address' => $p->address,
            'pincode' => $p->pincode,
            'description' => $p->description,
            'owner' => $p->owner ? [
                'id' => $p->owner->id,
                'name' => $p->owner->name,
                'mobile' => $p->owner->mobile,
                'type' => $p->owner->type->label(),
            ] : null,
            'dealCustomer' => $p->dealCustomer ? [
                'id' => $p->dealCustomer->id,
                'name' => $p->dealCustomer->name,
                'mobile' => $p->dealCustomer->mobile,
                'type' => $p->dealCustomer->type->label(),
                'label' => $p->status->customerLabel(),
                'at' => $p->deal_at?->toIso8601String(),
            ] : null,
            'creator' => $p->creator ? LeadPresenter::agent($p->creator) : null,
            'updatedAt' => $p->updated_at->toIso8601String(),
        ];
    }

    /**
     * @return array{id: int, url: string, thumbUrl: string, width: int|null, height: int|null}
     */
    public static function image(PropertyImage $image): array
    {
        return [
            'id' => $image->id,
            'url' => $image->url(),
            'thumbUrl' => $image->thumbUrl(),
            'width' => $image->width,
            'height' => $image->height,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function activity(PropertyActivity $a): array
    {
        $meta = $a->meta ?? [];

        $title = match ($a->type) {
            PropertyActivityType::Created => 'Listing added',
            PropertyActivityType::Imported => 'Listing imported from a spreadsheet',
            PropertyActivityType::Updated => match (true) {
                isset($meta['renumbered']['to']) => 'Unit number changed from '.($meta['renumbered']['from'] ?? 'none').' to '.$meta['renumbered']['to'],
                isset($meta['renamed']['from'], $meta['renamed']['to']) => 'Renamed from '.$meta['renamed']['from'].' to '.$meta['renamed']['to'],
                default => 'Details updated',
            },
            PropertyActivityType::StatusChanged => 'Marked as '.mb_strtolower(PropertyStatus::tryFrom($meta['to'] ?? '')?->label() ?? 'changed').(isset($meta['customer']) ? ': '.$meta['customer'] : ''),
            PropertyActivityType::PriceChanged => 'Price changed from '.self::inr((int) ($meta['from'] ?? 0)).' to '.self::inr((int) ($meta['to'] ?? 0)),
            PropertyActivityType::Assigned => isset($meta['to']) && $meta['to'] ? 'Listing agent: '.$meta['to'] : 'Listing agent removed',
            PropertyActivityType::PhotosAdded => ((int) $meta['count']) === 1 ? '1 photo added' : $meta['count'].' photos added',
            PropertyActivityType::PhotoRemoved => 'Photo removed',
            PropertyActivityType::Note => 'Note',
        };

        return [
            'id' => $a->id,
            'type' => $a->type->value,
            'title' => $title,
            'body' => $a->body,
            'at' => $a->created_at->toIso8601String(),
            'by' => $a->user->name ?? 'Irifly',
        ];
    }

    /**
     * A customer whose requirement this listing fits.
     *
     * @param  array{requirement: CustomerRequirement, reasons: list<string>}  $match
     * @return array<string, mixed>
     */
    public static function customerMatch(array $match): array
    {
        $customer = $match['requirement']->customer;

        return [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'mobile' => $customer->mobile,
                'type' => $customer->type->label(),
                'assignee' => $customer->assignee ? LeadPresenter::agent($customer->assignee) : null,
            ],
            'requirement' => CustomerPresenter::requirement($match['requirement']),
            'reasons' => $match['reasons'],
        ];
    }

    /**
     * Listings to choose from in other forms (a lead's interested property, for example).
     *
     * @return list<array{value: string, label: string}>
     */
    public static function choices(): array
    {
        return array_values(Property::query()
            ->when(Auth::user(), fn ($q, User $user) => $q->visibleTo($user))
            ->where('status', PropertyStatus::Available)
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'reference', 'name', 'locality'])
            ->map(fn (Property $p): array => ['value' => (string) $p->id, 'label' => "{$p->name}, {$p->locality} ({$p->reference})"])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'listingTypes' => array_map(
                fn (ListingType $t): array => ['value' => $t->value, 'label' => $t->label(), 'priceLabel' => $t->priceLabel(), 'monthly' => $t->isMonthly()],
                ListingType::cases(),
            ),
            'categories' => PropertyCategory::options(),
            'propertyTypes' => array_map(
                fn (PropertyType $t): array => ['value' => $t->value, 'label' => $t->label(), 'hasBedrooms' => $t->hasBedrooms()],
                PropertyType::cases(),
            ),
            'statuses' => PropertyStatus::optionsWithTone(),
            'furnishings' => Furnishing::options(),
            'facings' => Facing::options(),
            'possessions' => Possession::options(),
            'areaUnits' => AreaUnit::options(),
        ];
    }

    /** Short Indian amount for timeline titles: ₹1.20 Cr, ₹85.0 L, ₹45,000. */
    public static function inr(int $paise): string
    {
        $rupees = $paise / 100;

        return match (true) {
            $rupees >= 1_00_00_000 => '₹'.number_format($rupees / 1_00_00_000, 2).' Cr',
            $rupees >= 1_00_000 => '₹'.number_format($rupees / 1_00_000, 1).' L',
            default => '₹'.self::groupIndian((int) round($rupees)),
        };
    }

    /** 4500000 -> "45,00,000" */
    private static function groupIndian(int $n): string
    {
        $s = (string) $n;

        if (strlen($s) <= 3) {
            return $s;
        }

        $last3 = substr($s, -3);
        $rest = substr($s, 0, -3);

        return preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3;
    }
}
