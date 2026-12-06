<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A piece of work with a deadline, priority and owner.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property string $title
 * @property string|null $description
 * @property TaskPriority $priority
 * @property TaskStatus $status
 * @property CarbonInterface|null $due_at
 * @property bool $has_time
 * @property int|null $lead_id
 * @property int|null $customer_id
 * @property int|null $property_id
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property int|null $completed_by
 * @property CarbonInterface|null $completed_at
 */
class Task extends Model
{
    use BelongsToCompany;
    use BelongsToProject;
    use SoftDeletes;

    protected $guarded = ['id', 'company_id'];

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
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'due_at' => 'datetime',
            'has_time' => 'boolean',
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** The lead, customer or listing this task is about, if any. */
    public function related(): Lead|Customer|Property|null
    {
        return $this->lead ?? $this->customer ?? $this->property;
    }

    public function isOpen(): bool
    {
        return $this->status !== TaskStatus::Done;
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->due_at !== null && $this->due_at->isPast();
    }

    /**
     * Tasks this person may see: managers and above see the team's, sales
     * agents the ones assigned to them or set by them. Project limits apply.
     *
     * @param  Builder<Task>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if (! $user->canManageLeads()) {
            $query->where(fn (Builder $q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
        }
    }

    /** @param  Builder<Task>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', '!=', TaskStatus::Done->value);
    }

    /**
     * Open tasks first by deadline (none last), then the most urgent.
     *
     * @param  Builder<Task>  $query
     */
    public function scopeInWorkOrder(Builder $query): void
    {
        $query->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderByRaw("case priority when 'urgent' then 0 when 'high' then 1 when 'medium' then 2 else 3 end")
            ->orderBy('id');
    }
}
