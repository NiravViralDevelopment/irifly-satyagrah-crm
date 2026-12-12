<?php

namespace App\Models;

use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Enums\LeadSource;
use App\Enums\PreferredContact;
use App\Enums\RequirementStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\CarbonInterface;

/**
 * A buyer, seller, investor, tenant or landlord the business works with.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property CustomerType $type
 * @property string $name
 * @property string $mobile  E.164
 * @property string|null $alternate_mobile  E.164
 * @property string|null $email
 * @property PreferredContact $preferred_contact
 * @property string|null $address
 * @property string|null $city
 * @property string|null $pincode
 * @property string|null $occupation
 * @property string|null $organisation
 * @property CarbonInterface|null $date_of_birth
 * @property LeadSource $source
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property string|null $notes
 * @property CarbonInterface|null $last_contacted_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Customer extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use SoftDeletes;

    /** Attributes are set by actions after validation; never from raw request input. */
    protected $guarded = ['id', 'company_id', 'project_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'type' => CustomerType::class,
            'source' => LeadSource::class,
            'preferred_contact' => PreferredContact::class,
            'date_of_birth' => 'date',
            'last_contacted_at' => 'datetime',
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
     * Active requirements first, then the newest.
     *
     * @return HasMany<CustomerRequirement, $this>
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(CustomerRequirement::class);
    }

    /**
     * @return HasMany<CustomerActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(CustomerActivity::class)->latest('created_at')->latest('id');
    }

    /**
     * Leads that became, or were matched to, this customer.
     *
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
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
     * Listings this customer owns (as seller or landlord).
     *
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_customer_id');
    }

    /**
     * Listings this customer booked, bought or rented.
     *
     * @return HasMany<Property, $this>
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Property::class, 'deal_customer_id');
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(CustomerActivityType $type, ?User $by, ?string $body = null, array $meta = []): CustomerActivity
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
     * Customers this user may see: everything for owners, admins and managers;
     * agents see customers assigned to them or created by them.
     *
     * @param  Builder<Customer>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if ($user->canManageLeads()) {
            return;
        }

        $query->where(function (Builder $q) use ($user): void {
            $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
        });
    }

    /**
     * Filters from the customers page.
     *
     * @param  Builder<Customer>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $digits = preg_replace('/\D/', '', $term) ?? '';

            $query->where(function (Builder $q) use ($term, $digits): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('organisation', 'like', $like);

                if (strlen($digits) >= 3) {
                    $q->orWhere('mobile', 'like', '%'.$digits.'%')
                        ->orWhere('alternate_mobile', 'like', '%'.$digits.'%');
                }
            });
        }

        $query
            ->when($filters['type'] ?? null, fn (Builder $q, string $v) => $q->where('type', $v))
            ->when($filters['source'] ?? null, fn (Builder $q, string $v) => $q->where('source', $v))
            ->when($filters['city'] ?? null, fn (Builder $q, string $v) => $q->where('city', $v));

        $agent = $filters['agent'] ?? null;

        if ($agent === 'unassigned') {
            $query->whereNull('assigned_to');
        } elseif ($agent !== null && $agent !== '') {
            $query->where('assigned_to', (int) $agent);
        }

        match ($filters['requirement'] ?? null) {
            'active' => $query->whereHas('requirements', fn (Builder $q) => $q->where('status', RequirementStatus::Active)),
            'none' => $query->whereDoesntHave('requirements', fn (Builder $q) => $q->where('status', RequirementStatus::Active)),
            default => null,
        };
    }

    /**
     * @param  Builder<Customer>  $query
     */
    public function scopeSorted(Builder $query, ?string $sort): void
    {
        match ($sort) {
            'oldest' => $query->oldest()->oldest('id'),
            'name' => $query->orderBy('name')->latest('id'),
            'contacted' => $query->orderByRaw('last_contacted_at is null')->orderByDesc('last_contacted_at')->latest('id'),
            default => $query->latest()->latest('id'),
        };
    }
}
