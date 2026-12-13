<?php

namespace App\Models;

use App\Enums\SiteVisitStatus;
use App\Enums\VisitInterest;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A lead or customer coming to see a project or a unit.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property int|null $lead_id
 * @property int|null $customer_id
 * @property int|null $property_id
 * @property CarbonInterface $scheduled_at
 * @property SiteVisitStatus $status
 * @property int|null $visitors
 * @property bool $pickup
 * @property string|null $notes
 * @property VisitInterest|null $interest
 * @property string|null $feedback
 * @property string|null $cancel_reason
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property int|null $completed_by
 * @property CarbonInterface|null $completed_at
 * @property int|null $follow_up_id the call planned after the visit
 * @property string|null $feedback_token for the customer's own feedback page
 * @property int|null $customer_rating 1 to 5, from the customer
 * @property string|null $customer_feedback
 * @property CarbonInterface|null $customer_feedback_at
 */
class SiteVisit extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $guarded = ['id', 'company_id', 'feedback_token'];

    protected $hidden = ['feedback_token'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'lead_id' => 'integer',
            'customer_id' => 'integer',
            'property_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'completed_by' => 'integer',
            'visitors' => 'integer',
            'pickup' => 'boolean',
            'status' => SiteVisitStatus::class,
            'interest' => VisitInterest::class,
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'follow_up_id' => 'integer',
            'customer_rating' => 'integer',
            'customer_feedback_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<User, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** The lead or customer who is visiting. */
    public function subject(): Lead|Customer|null
    {
        return $this->lead ?? $this->customer;
    }

    /** Where they are going: the unit if one is chosen, otherwise the project. */
    public function place(): ?string
    {
        $property = $this->property;

        if ($property !== null) {
            return $property->name;
        }

        return $this->project_id !== null ? $this->project?->name : null;
    }

    /** A scheduled visit whose time has passed without anyone recording how it went. */
    public function needsUpdate(): bool
    {
        return $this->status === SiteVisitStatus::Scheduled && $this->scheduled_at->isPast();
    }

    /**
     * Managers and above see the team's visits; sales agents the ones they take
     * or set up. Project limits apply.
     *
     * @param  Builder<SiteVisit>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if (! $user->canManageLeads()) {
            $query->where(fn (Builder $q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
        }
    }

    /**
     * Hide visits whose lead or customer was deleted.
     *
     * @param  Builder<SiteVisit>  $query
     */
    public function scopeWithLiveSubject(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('lead_id')->orWhereHas('lead'))
            ->where(fn (Builder $q) => $q->whereNull('customer_id')->orWhereHas('customer'));
    }

    /**
     * today, upcoming, to_update (time passed, not recorded), done or missed, in the group's time zone.
     *
     * @param  Builder<SiteVisit>  $query
     */
    public function scopeTab(Builder $query, string $tab, string $timezone): void
    {
        $startOfToday = now($timezone)->startOfDay()->utc();
        $endOfToday = now($timezone)->endOfDay()->utc();

        match ($tab) {
            'to_update' => $query->where('status', SiteVisitStatus::Scheduled)->where('scheduled_at', '<', $startOfToday),
            'today' => $query->where('status', SiteVisitStatus::Scheduled)->whereBetween('scheduled_at', [$startOfToday, $endOfToday]),
            'upcoming' => $query->where('status', SiteVisitStatus::Scheduled)->where('scheduled_at', '>', $endOfToday),
            'done' => $query->where('status', SiteVisitStatus::Done),
            'missed' => $query->whereIn('status', [SiteVisitStatus::NoShow, SiteVisitStatus::Cancelled]),
            default => $query->where('status', SiteVisitStatus::Scheduled),
        };
    }
}
