<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step of a sale's payment schedule: on booking, on agreement, on possession.
 *
 * @property int $id
 * @property int $company_id
 * @property int $booking_id
 * @property string $label
 * @property int $amount  paise
 * @property CarbonInterface|null $due_on
 * @property int $position
 */
class BookingInstallment extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'amount' => 'integer',
            'due_on' => 'date',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
