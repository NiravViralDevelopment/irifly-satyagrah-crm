<?php

namespace App\Models;

use App\Enums\PropertyActivityType;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in a property's timeline. Append-only.
 *
 * @property int $id
 * @property int $company_id
 * @property int $property_id
 * @property int|null $user_id
 * @property PropertyActivityType $type
 * @property string|null $body
 * @property array<string, mixed>|null $meta
 * @property CarbonInterface $created_at
 */
class PropertyActivity extends Model
{
    use BelongsToCompany;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => PropertyActivityType::class,
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
