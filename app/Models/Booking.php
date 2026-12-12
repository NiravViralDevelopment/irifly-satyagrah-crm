<?php

namespace App\Models;

use App\Enums\BookingActivityType;
use App\Enums\BookingStatus;
use App\Enums\PaymentMode;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A sale: one unit sold to one customer, with the money agreed, the token
 * taken, and what has happened since.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property string $reference
 * @property int $property_id
 * @property int $customer_id
 * @property int|null $lead_id
 * @property BookingStatus $status
 * @property CarbonInterface $booked_on
 * @property int $agreement_value  paise
 * @property int $discount  paise
 * @property string|null $discount_reason
 * @property int $other_charges  paise
 * @property int $net_value  paise
 * @property int|null $token_amount  paise
 * @property CarbonInterface|null $token_paid_on
 * @property PaymentMode|null $token_mode
 * @property string|null $token_reference
 * @property CarbonInterface|null $agreement_on
 * @property string|null $agreement_number
 * @property CarbonInterface|null $registered_on
 * @property CarbonInterface|null $cancelled_on
 * @property string|null $cancellation_reason
 * @property int|null $refund_amount  paise
 * @property CarbonInterface|null $refunded_on
 * @property string|null $notes
 * @property int|null $assigned_to
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Booking extends Model
{
    use BelongsToCompany;
    use BelongsToProject;
    use SoftDeletes;

    protected $guarded = ['id', 'company_id', 'reference'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'property_id' => 'integer',
            'customer_id' => 'integer',
            'lead_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'status' => BookingStatus::class,
            'booked_on' => 'date',
            'agreement_value' => 'integer',
            'discount' => 'integer',
            'other_charges' => 'integer',
            'net_value' => 'integer',
            'token_amount' => 'integer',
            'token_paid_on' => 'date',
            'token_mode' => PaymentMode::class,
            'agreement_on' => 'date',
            'registered_on' => 'date',
            'cancelled_on' => 'date',
            'refund_amount' => 'integer',
            'refunded_on' => 'date',
        ];
    }

    /**
     * What the net value comes to. Kept in one place so the form, the importer
     * and the tests agree.
     */
    public static function netOf(int $agreementValue, int $discount, int $otherCharges): int
    {
        return max(0, $agreementValue - $discount) + $otherCharges;
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<BookingPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class)->orderBy('paid_on')->orderBy('id');
    }

    /**
     * @return HasMany<BookingInstallment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(BookingInstallment::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<BookingActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(BookingActivity::class)->latest('created_at')->latest('id');
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(BookingActivityType $type, ?User $by, ?string $body = null, array $meta = []): BookingActivity
    {
        return $this->activities()->create([
            'company_id' => $this->company_id,
            'user_id' => $by?->id,
            'type' => $type,
            'body' => $body,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    /**
     * Sales staff see their own sales; managers see every sale in the projects
     * they can reach.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if ($user->canManageLeads()) {
            return;
        }

        $query->where(function (Builder $q) use ($user): void {
            $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
        });
    }

    /**
     * Search by reference, customer, unit; and narrow by status, project or
     * sales person.
     *
     * @param  Builder<$this>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

            $query->where(function (Builder $q) use ($like): void {
                $q->where('reference', 'like', $like)
                    ->orWhere('agreement_number', 'like', $like)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like)->orWhere('mobile', 'like', $like))
                    ->orWhereHas('property', fn ($p) => $p->where('name', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhere('unit_number', 'like', $like));
            });
        }

        $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $v === 'live'
                ? $q->live()
                : $q->where('status', $v))
            ->when($filters['assigned_to'] ?? null, fn (Builder $q, string $v) => $v === 'unassigned'
                ? $q->whereNull('assigned_to')
                : $q->where('assigned_to', (int) $v))
            ->when($filters['from'] ?? null, fn (Builder $q, string $v) => $q->whereDate('booked_on', '>=', $v))
            ->when($filters['to'] ?? null, fn (Builder $q, string $v) => $q->whereDate('booked_on', '<=', $v));
    }

    /**
     * Rows whose date column falls on or between two calendar days.
     *
     * @param  Builder<$this>  $query
     * @param  string  $from  Y-m-d, included
     * @param  string  $to  Y-m-d, included
     */
    public function scopeDatedBetween(Builder $query, string $column, string $from, string $to): void
    {
        $query->whereDate($column, '>=', $from)->whereDate($column, '<=', $to);
    }

    /**
     * Sales that still count: everything but cancelled.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', '!=', BookingStatus::Cancelled);
    }
}
