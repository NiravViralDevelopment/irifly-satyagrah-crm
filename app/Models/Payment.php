<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A subscription payment from a group to Irifly. Not scoped to the signed-in
 * group automatically: group pages always filter by company_id, and the super
 * admin sees every group's payments.
 *
 * @property int $id
 * @property int $company_id
 * @property string $reference
 * @property int|null $plan_id
 * @property string $plan_name
 * @property BillingCycle $billing_cycle
 * @property int $months
 * @property int $amount  paise before GST
 * @property string $gst_percent
 * @property int $gst_amount
 * @property int $total  paise with GST
 * @property PaymentMethod $method
 * @property PaymentStatus $status
 * @property string|null $transaction_reference
 * @property string|null $proof_path
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property Carbon|null $paid_at
 * @property int|null $requested_by
 * @property Carbon|null $submitted_at
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $rejection_reason
 * @property string|null $notes
 * @property Carbon $created_at
 */
class Payment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'plan_id' => 'integer',
            'billing_cycle' => BillingCycle::class,
            'months' => 'integer',
            'amount' => 'integer',
            'gst_amount' => 'integer',
            'total' => 'integer',
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'paid_at' => 'datetime',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
