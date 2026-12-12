<?php

namespace App\Models;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\InquiryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\CarbonInterface;

/**
 * One request from someone: about a listing, or what they are looking for.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property string $reference
 * @property string $name
 * @property string $mobile  E.164
 * @property string|null $email
 * @property LeadSource $channel
 * @property CarbonInterface $received_at
 * @property string|null $message
 * @property int|null $property_id
 * @property int|null $lead_id
 * @property int|null $customer_id
 * @property RequirementIntent|null $intent
 * @property PropertyCategory|null $property_category
 * @property PropertyType|null $property_type
 * @property int|null $bedrooms
 * @property int|null $budget_from  paise
 * @property int|null $budget_to  paise
 * @property string|null $locations
 * @property InquiryStatus $status
 * @property CarbonInterface|null $responded_at
 * @property CarbonInterface|null $closed_at
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Inquiry extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    /** @use HasFactory<InquiryFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $guarded = ['id', 'company_id', 'reference', 'lead_id', 'customer_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'property_id' => 'integer',
            'lead_id' => 'integer',
            'customer_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'channel' => LeadSource::class,
            'received_at' => 'datetime',
            'intent' => RequirementIntent::class,
            'property_category' => PropertyCategory::class,
            'property_type' => PropertyType::class,
            'bedrooms' => 'integer',
            'budget_from' => 'integer',
            'budget_to' => 'integer',
            'status' => InquiryStatus::class,
            'responded_at' => 'datetime',
            'closed_at' => 'datetime',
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
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<InquiryActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(InquiryActivity::class)->latest('created_at')->latest('id');
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(InquiryActivityType $type, ?User $by, ?string $body = null, array $meta = []): InquiryActivity
    {
        return $this->activities()->create([
            'company_id' => $this->company_id,
            'user_id' => $by?->id,
            'type' => $type,
            'body' => $body,
            'meta' => $meta ?: null,
        ]);
    }

    /** The inquiry's wish, as an unsaved requirement the listing matcher understands. */
    public function asRequirement(): ?CustomerRequirement
    {
        if ($this->intent === null) {
            return null;
        }

        $requirement = new CustomerRequirement;
        $requirement->company_id = $this->company_id;
        $requirement->forceFill([
            'intent' => $this->intent,
            'property_category' => $this->property_category,
            'property_type' => $this->property_type,
            'bedrooms' => $this->bedrooms,
            'budget_from' => $this->budget_from,
            'budget_to' => $this->budget_to,
            'locations' => $this->locations,
        ]);

        return $requirement;
    }

    /**
     * Same visibility as leads: managers see all; agents see inquiries assigned to them or added by them.
     *
     * @param  Builder<Inquiry>  $query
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
     * @param  Builder<Inquiry>  $query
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
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('locations', 'like', $like);

                if (strlen($digits) >= 3) {
                    $q->orWhere('mobile', 'like', '%'.$digits.'%');
                }
            });
        }

        $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $v === 'open'
                ? $q->whereIn('status', [InquiryStatus::New, InquiryStatus::InProgress])
                : $q->where('status', $v))
            ->when($filters['channel'] ?? null, fn (Builder $q, string $v) => $q->where('channel', $v))
            ->when($filters['intent'] ?? null, fn (Builder $q, string $v) => $q->where('intent', $v))
            ->when($filters['property'] ?? null, fn (Builder $q, string $v) => $q->where('property_id', (int) $v));

        $agent = $filters['agent'] ?? null;

        if ($agent === 'unassigned') {
            $query->whereNull('assigned_to');
        } elseif ($agent !== null && $agent !== '') {
            $query->where('assigned_to', (int) $agent);
        }
    }
}
