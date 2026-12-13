<?php

namespace App\Models;

use App\Actions\Leads\FindDuplicates;
use App\Enums\ActivityType;
use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use App\Support\CurrentCompany;
use Carbon\CarbonInterface;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property int|null $customer_id
 * @property int|null $property_id
 * @property string $name
 * @property string $mobile E.164, e.g. +919820041123
 * @property string|null $email
 * @property string|null $interested_property
 * @property int|null $budget_from paise
 * @property int|null $budget_to paise
 * @property string|null $preferred_location
 * @property PropertyCategory|null $property_category
 * @property LeadSource $source
 * @property LeadStatus $status
 * @property LeadRating|null $rating
 * @property string|null $rating_source manual, visit, call or feedback
 * @property CarbonInterface|null $rating_set_at
 * @property int|null $campaign_id
 * @property array<string, string>|null $utm utm_source, utm_medium, utm_campaign, utm_term, utm_content
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property CarbonInterface|null $next_follow_up_at
 * @property string|null $notes
 * @property string|null $lost_reason
 * @property CarbonInterface|null $converted_at
 * @property CarbonInterface|null $last_contacted_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Lead extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    use SoftDeletes;

    /** Attributes set by actions after validation; never from raw request input. */
    protected $guarded = ['id', 'company_id', 'customer_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'customer_id' => 'integer',
            'property_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'status' => LeadStatus::class,
            'rating' => LeadRating::class,
            'rating_set_at' => 'datetime',
            'source' => LeadSource::class,
            'property_category' => PropertyCategory::class,
            'budget_from' => 'integer',
            'budget_to' => 'integer',
            'next_follow_up_at' => 'datetime',
            'converted_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'campaign_id' => 'integer',
            'utm' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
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
     * The listing this lead asked about.
     *
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * The customer profile this lead became.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<LeadActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest('created_at')->latest('id');
    }

    /**
     * Record something that happened to this lead in its timeline.
     *
     * @param  array<string, mixed>  $meta
     */
    public function log(ActivityType $type, ?User $by, ?string $body = null, array $meta = []): LeadActivity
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
     * Leads this user may see: everything for owners, admins and managers;
     * agents see leads assigned to them or created by them.
     *
     * @param  Builder<Lead>  $query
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
     * List filters from the leads page. Times are compared in the company's time zone.
     *
     * @param  Builder<Lead>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters, string $timezone): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $digits = preg_replace('/\D/', '', $term) ?? '';

            $query->where(function (Builder $q) use ($term, $digits): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('preferred_location', 'like', $like)
                    ->orWhere('interested_property', 'like', $like);

                if (strlen($digits) >= 3) {
                    $q->orWhere('mobile', 'like', '%'.$digits.'%');
                }
            });
        }

        $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($filters['source'] ?? null, fn (Builder $q, string $v) => $q->where('source', $v))
            ->when($filters['category'] ?? null, fn (Builder $q, string $v) => $q->where('property_category', $v))
            ->when($filters['rating'] ?? null, fn (Builder $q, string $v) => $v === 'none' ? $q->whereNull('rating') : $q->where('rating', $v))
            ->when($filters['campaign'] ?? null, fn (Builder $q, string $v) => $v === 'none' ? $q->whereNull('campaign_id') : $q->where('campaign_id', (int) $v));

        if (! empty($filters['dup'])) {
            FindDuplicates::scope($query, (int) CurrentCompany::id());
        }

        $agent = $filters['agent'] ?? null;

        if ($agent === 'unassigned') {
            $query->whereNull('assigned_to');
        } elseif ($agent !== null && $agent !== '') {
            $query->where('assigned_to', (int) $agent);
        }

        $startOfToday = now($timezone)->startOfDay()->utc();
        $endOfToday = now($timezone)->endOfDay()->utc();

        match ($filters['followup'] ?? null) {
            'overdue' => $query->where('next_follow_up_at', '<', now())->whereNotIn('status', [LeadStatus::Converted, LeadStatus::Lost]),
            'today' => $query->whereBetween('next_follow_up_at', [$startOfToday, $endOfToday]),
            'upcoming' => $query->where('next_follow_up_at', '>', $endOfToday),
            'none' => $query->whereNull('next_follow_up_at'),
            default => null,
        };
    }

    /**
     * @param  Builder<Lead>  $query
     */
    public function scopeSorted(Builder $query, ?string $sort): void
    {
        match ($sort) {
            'oldest' => $query->oldest()->oldest('id'),
            'followup' => $query->orderByRaw('next_follow_up_at is null')->orderBy('next_follow_up_at')->latest('id'),
            'name' => $query->orderBy('name')->latest('id'),
            'budget' => $query->orderByDesc('budget_to')->latest('id'),
            default => $query->latest()->latest('id'),
        };
    }
}
