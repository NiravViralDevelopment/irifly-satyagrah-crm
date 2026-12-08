<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one sales person is expected to sell in one month.
 *
 * @property int $id
 * @property int $company_id
 * @property int $user_id
 * @property CarbonInterface $month first day of the month
 * @property int $target_value paise
 * @property int $target_units
 * @property int|null $created_by
 */
class SalesTarget extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'month' => 'date',
            'target_value' => 'integer',
            'target_units' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
