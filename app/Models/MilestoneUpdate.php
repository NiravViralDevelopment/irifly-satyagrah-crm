<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One report of progress against a stage of work.
 *
 * @property int $id
 * @property int $company_id
 * @property int $milestone_id
 * @property CarbonInterface $reported_on
 * @property int $progress  0 to 100, as at that date
 * @property string|null $note
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class MilestoneUpdate extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'milestone_id' => 'integer',
            'reported_on' => 'date',
            'progress' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ConstructionMilestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ConstructionMilestone::class, 'milestone_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
