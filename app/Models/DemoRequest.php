<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\CarbonInterface;

/**
 * Someone on the landing page asked for a demo. Belongs to no group: only
 * Irifly's super admins see these.
 *
 * @property int $id
 * @property string $name
 * @property string $mobile  E.164, +91XXXXXXXXXX
 * @property string|null $email
 * @property string|null $business
 * @property string|null $city
 * @property string|null $team_size
 * @property string|null $message
 * @property string|null $ip
 * @property CarbonInterface|null $contacted_at
 * @property int|null $contacted_by
 * @property CarbonInterface $created_at
 */
class DemoRequest extends Model
{
    public const TEAM_SIZES = ['1-5', '6-15', '16-30', '30+'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'contacted_at' => 'datetime',
            'contacted_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function contactedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contacted_by');
    }
}
