<?php

namespace App\Models;

use App\Enums\ActivityType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\CarbonInterface;

/**
 * One entry in a lead's timeline. Append-only: entries are never edited.
 *
 * @property int $id
 * @property int $company_id
 * @property int $lead_id
 * @property int|null $user_id
 * @property ActivityType $type
 * @property string|null $body
 * @property array<string, mixed>|null $meta
 * @property CarbonInterface $created_at
 */
class LeadActivity extends Model
{
    use BelongsToCompany;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
