<?php

namespace App\Models;

use App\Enums\MilestoneStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A stage of work on a project, with its own progress and dates.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property string $name
 * @property string|null $description
 * @property MilestoneStatus $status
 * @property int $progress  0 to 100
 * @property int $weight  share of the project
 * @property CarbonInterface|null $planned_start
 * @property CarbonInterface|null $planned_end
 * @property CarbonInterface|null $actual_start
 * @property CarbonInterface|null $actual_end
 * @property int|null $contractor_id
 * @property int $position
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class ConstructionMilestone extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $table = 'construction_milestones';

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'status' => MilestoneStatus::class,
            'progress' => 'integer',
            'weight' => 'integer',
            'planned_start' => 'date',
            'planned_end' => 'date',
            'actual_start' => 'date',
            'actual_end' => 'date',
            'contractor_id' => 'integer',
            'position' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /**
     * Whether the stage has passed its planned end without finishing.
     */
    public function isLate(string $today): bool
    {
        return $this->status->isOpen()
            && $this->planned_end !== null
            && $this->planned_end->toDateString() < $today;
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<ConstructionParty, $this>
     */
    public function contractor(): BelongsTo
    {
        return $this->belongsTo(ConstructionParty::class, 'contractor_id');
    }

    /**
     * @return HasMany<MilestoneUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(MilestoneUpdate::class, 'milestone_id')->latest('reported_on')->latest('id');
    }

    /**
     * @return HasMany<QualityInspection, $this>
     */
    public function inspections(): HasMany
    {
        return $this->hasMany(QualityInspection::class, 'milestone_id');
    }

    /**
     * Stages in the order they are worked.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeInOrder(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}
