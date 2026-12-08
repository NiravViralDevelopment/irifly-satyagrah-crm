<?php

namespace App\Models;

use App\Enums\BookingActivityType;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in a sale's timeline. Append-only.
 *
 * @property int $id
 * @property int $company_id
 * @property int $booking_id
 * @property int|null $user_id
 * @property BookingActivityType $type
 * @property string|null $body
 * @property array<string, mixed>|null $meta
 * @property CarbonInterface $created_at
 */
class BookingActivity extends Model
{
    use BelongsToCompany;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => BookingActivityType::class,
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
