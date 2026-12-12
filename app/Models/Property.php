<?php

namespace App\Models;

use App\Enums\AreaUnit;
use App\Enums\Facing;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\Possession;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\CarbonInterface;

/**
 * A listing: a property the company is selling, renting out or leasing.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property string $reference
 * @property string $name
 * @property string|null $unit_number  the unit's number in its project, e.g. 12 or P2324
 * @property ListingType $listing_type
 * @property PropertyCategory $property_category
 * @property PropertyType $property_type
 * @property PropertyStatus $status
 * @property int $price  paise; per month for rent and lease
 * @property bool $price_negotiable
 * @property int|null $deposit  paise
 * @property string|null $area
 * @property AreaUnit $area_unit
 * @property int|null $area_sq_ft
 * @property int|null $bedrooms
 * @property int|null $bathrooms
 * @property Furnishing|null $furnishing
 * @property int|null $parking
 * @property int|null $floor
 * @property int|null $total_floors
 * @property Facing|null $facing
 * @property Possession|null $possession
 * @property CarbonInterface|null $available_from
 * @property string|null $rera_number
 * @property string|null $project_name
 * @property string $locality
 * @property string|null $city
 * @property string|null $address
 * @property string|null $pincode
 * @property string|null $description
 * @property int|null $owner_customer_id
 * @property int|null $deal_customer_id
 * @property CarbonInterface|null $deal_at
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Property extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    use SoftDeletes;

    /** Attributes are set by actions after validation; never from raw request input. */
    protected $guarded = ['id', 'company_id', 'reference'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'owner_customer_id' => 'integer',
            'deal_customer_id' => 'integer',
            'deal_at' => 'datetime',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'listing_type' => ListingType::class,
            'property_category' => PropertyCategory::class,
            'property_type' => PropertyType::class,
            'status' => PropertyStatus::class,
            'price' => 'integer',
            'price_negotiable' => 'boolean',
            'deposit' => 'integer',
            'area' => 'decimal:2',
            'area_unit' => AreaUnit::class,
            'area_sq_ft' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'furnishing' => Furnishing::class,
            'parking' => 'integer',
            'floor' => 'integer',
            'total_floors' => 'integer',
            'facing' => Facing::class,
            'possession' => Possession::class,
            'available_from' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The seller or landlord, when they are a customer.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'owner_customer_id');
    }

    /**
     * The customer who booked, bought or rented this listing.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function dealCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'deal_customer_id');
    }

    /**
     * Photos in display order; the first is the cover.
     *
     * @return HasMany<PropertyImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasOne<PropertyImage, $this>
     */
    public function cover(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->ofMany(['position' => 'min', 'id' => 'min']);
    }

    /**
     * @return HasMany<PropertyActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(PropertyActivity::class)->latest('created_at')->latest('id');
    }

    /**
     * Inquiries from this person, or about this listing.
     *
     * @return HasMany<Inquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /**
     * Leads that asked about this listing.
     *
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(PropertyActivityType $type, ?User $by, ?string $body = null, array $meta = []): PropertyActivity
    {
        return $this->activities()->create([
            'company_id' => $this->company_id,
            'user_id' => $by?->id,
            'type' => $type,
            'body' => $body,
            'meta' => $meta ?: null,
        ]);
    }

    /**
     * Listings this user may see: every listing in the group, except those in
     * projects a sales agent or manager is not part of.
     *
     * @param  Builder<Property>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);
    }

    /**
     * Filters from the properties page.
     *
     * @param  Builder<Property>  $query
     * @param  array<string, mixed>  $filters  prices in paise
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $query->where(function (Builder $q) use ($term): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $q->where('name', 'like', $like)
                    ->orWhere('unit_number', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('project_name', 'like', $like)
                    ->orWhere('locality', 'like', $like)
                    ->orWhere('city', 'like', $like);
            });
        }

        $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($filters['listing'] ?? null, fn (Builder $q, string $v) => $q->where('listing_type', $v))
            ->when($filters['category'] ?? null, fn (Builder $q, string $v) => $q->where('property_category', $v))
            ->when($filters['type'] ?? null, fn (Builder $q, string $v) => $q->where('property_type', $v))
            ->when($filters['city'] ?? null, fn (Builder $q, string $v) => $q->where('city', $v))
            ->when($filters['min_price'] ?? null, fn (Builder $q, int $v) => $q->where('price', '>=', $v))
            ->when($filters['max_price'] ?? null, fn (Builder $q, int $v) => $q->where('price', '<=', $v));

        $bhk = $filters['bhk'] ?? null;

        if ($bhk !== null && $bhk !== '') {
            (int) $bhk >= 5 ? $query->where('bedrooms', '>=', 5) : $query->where('bedrooms', (int) $bhk);
        }

        $agent = $filters['agent'] ?? null;

        if ($agent === 'unassigned') {
            $query->whereNull('assigned_to');
        } elseif ($agent !== null && $agent !== '') {
            $query->where('assigned_to', (int) $agent);
        }
    }

    /**
     * @param  Builder<Property>  $query
     */
    public function scopeSorted(Builder $query, ?string $sort): void
    {
        match ($sort) {
            'oldest' => $query->oldest()->oldest('id'),
            'price_low' => $query->orderBy('price')->latest('id'),
            'price_high' => $query->orderByDesc('price')->latest('id'),
            // Unit numbers in order: B2 before B10.
            'unit' => $query->orderByRaw('unit_number is null')->orderByRaw('length(unit_number)')->orderBy('unit_number')
                ->orderByRaw('length(name)')->orderBy('name')->orderBy('id'),
            'area' => $query->orderByRaw('area_sq_ft is null')->orderByDesc('area_sq_ft')->latest('id'),
            default => $query->latest()->latest('id'),
        };
    }
}
