<?php

namespace App\Models;

use App\Enums\PaymentMode;
use App\Enums\ReceiptStatus;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One payment received against a sale, with its receipt number.
 *
 * @property int $id
 * @property int $company_id
 * @property int $booking_id
 * @property string $reference  receipt number
 * @property int $amount  paise
 * @property CarbonInterface $paid_on
 * @property PaymentMode $mode
 * @property string|null $instrument  cheque, UTR or transaction number
 * @property string|null $bank
 * @property ReceiptStatus $status
 * @property bool $is_token
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class BookingPayment extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id', 'reference'];

    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'amount' => 'integer',
            'paid_on' => 'date',
            'mode' => PaymentMode::class,
            'status' => ReceiptStatus::class,
            'is_token' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Payments whose money has arrived.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeCleared(Builder $query): void
    {
        // Qualified: bookings also has a status column, so this scope is used
        // alongside a join to it.
        $query->where($query->getModel()->qualifyColumn('status'), ReceiptStatus::Cleared);
    }
}
