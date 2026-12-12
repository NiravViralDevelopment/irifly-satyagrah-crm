<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A day's labour on site: how many hands, at what rate, for what it cost.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int|null $contractor_id
 * @property int|null $milestone_id
 * @property CarbonInterface $worked_on
 * @property int $skilled
 * @property int $unskilled
 * @property int $skilled_rate  paise a head a day
 * @property int $unskilled_rate  paise a head a day
 * @property int $amount  paise
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class LabourEntry extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'contractor_id' => 'integer',
            'milestone_id' => 'integer',
            'worked_on' => 'date',
            'skilled' => 'integer',
            'unskilled' => 'integer',
            'skilled_rate' => 'integer',
            'unskilled_rate' => 'integer',
            'amount' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /**
     * What a day's labour comes to. Kept in one place so the form, the model
     * and the tests agree.
     */
    public static function costOf(int $skilled, int $skilledRate, int $unskilled, int $unskilledRate): int
    {
        return $skilled * $skilledRate + $unskilled * $unskilledRate;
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
     * @return BelongsTo<ConstructionMilestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ConstructionMilestone::class, 'milestone_id');
    }
}
