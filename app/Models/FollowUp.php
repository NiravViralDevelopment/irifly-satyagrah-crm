<?php

namespace App\Models;

use App\Enums\FollowUpOutcome;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A planned call, WhatsApp, meeting or email with a lead, customer or inquirer.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property int|null $lead_id
 * @property int|null $customer_id
 * @property int|null $inquiry_id
 * @property FollowUpType $type
 * @property CarbonInterface $due_at
 * @property FollowUpStatus $status
 * @property string|null $notes
 * @property FollowUpOutcome|null $outcome
 * @property string|null $result
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property int|null $completed_by
 * @property CarbonInterface|null $completed_at
 */
class FollowUp extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'lead_id' => 'integer',
            'customer_id' => 'integer',
            'inquiry_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'type' => FollowUpType::class,
            'status' => FollowUpStatus::class,
            'outcome' => FollowUpOutcome::class,
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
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

    /** @return BelongsTo<Inquiry, $this> */
    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** The lead, customer or inquiry this follow-up is with. */
    public function subject(): Lead|Customer|Inquiry|null
    {
        return $this->lead ?? $this->customer ?? $this->inquiry;
    }

    public function isOverdue(): bool
    {
        return $this->status === FollowUpStatus::Pending && $this->due_at->isPast();
    }

    /**
     * Follow-ups this person may see: managers and above see the team's, sales
     * agents their own (assigned to them or set by them). Project limits apply.
     *
     * @param  Builder<FollowUp>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if (! $user->canManageLeads()) {
            $query->where(fn (Builder $q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
        }
    }

    /**
     * Hide follow-ups whose lead, customer or inquiry was deleted.
     *
     * @param  Builder<FollowUp>  $query
     */
    public function scopeWithLiveSubject(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('lead_id')->orWhereHas('lead'))
            ->where(fn (Builder $q) => $q->whereNull('customer_id')->orWhereHas('customer'))
            ->where(fn (Builder $q) => $q->whereNull('inquiry_id')->orWhereHas('inquiry'));
    }

    /**
     * overdue, today, upcoming or done, in the group's time zone.
     *
     * @param  Builder<FollowUp>  $query
     */
    public function scopeTab(Builder $query, string $tab, string $timezone): void
    {
        $startOfToday = now($timezone)->startOfDay()->utc();
        $endOfToday = now($timezone)->endOfDay()->utc();

        match ($tab) {
            'overdue' => $query->where('status', FollowUpStatus::Pending)->where('due_at', '<', $startOfToday),
            'today' => $query->where('status', FollowUpStatus::Pending)->whereBetween('due_at', [$startOfToday, $endOfToday]),
            'upcoming' => $query->where('status', FollowUpStatus::Pending)->where('due_at', '>', $endOfToday),
            'done' => $query->where('status', FollowUpStatus::Done),
            'cancelled' => $query->where('status', FollowUpStatus::Cancelled),
            default => $query->where('status', FollowUpStatus::Pending),
        };
    }
}
