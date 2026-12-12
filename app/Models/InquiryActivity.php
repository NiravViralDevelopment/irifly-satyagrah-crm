<?php

namespace App\Models;

use App\Enums\InquiryActivityType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\CarbonInterface;

/**
 * One entry in an inquiry's timeline. Append-only.
 *
 * @property int $id
 * @property int $company_id
 * @property int $inquiry_id
 * @property int|null $user_id
 * @property InquiryActivityType $type
 * @property string|null $body
 * @property array<string, mixed>|null $meta
 * @property CarbonInterface $created_at
 */
class InquiryActivity extends Model
{
    use BelongsToCompany;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => InquiryActivityType::class,
            'meta' => 'array',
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
