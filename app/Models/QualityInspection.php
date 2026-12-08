<?php

namespace App\Models;

use App\Enums\InspectionResult;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A check on finished work, and what it found.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int|null $milestone_id
 * @property string $title
 * @property CarbonInterface $inspected_on
 * @property InspectionResult $result
 * @property string|null $inspector
 * @property string|null $findings
 * @property CarbonInterface|null $recheck_on
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class QualityInspection extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'milestone_id' => 'integer',
            'inspected_on' => 'date',
            'result' => InspectionResult::class,
            'recheck_on' => 'date',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<ConstructionMilestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ConstructionMilestone::class, 'milestone_id');
    }
}
