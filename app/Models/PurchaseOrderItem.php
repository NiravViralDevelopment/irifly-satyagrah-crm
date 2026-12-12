<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One material on an order, and how much of it has arrived.
 *
 * @property int $id
 * @property int $company_id
 * @property int $purchase_order_id
 * @property int $material_id
 * @property int $quantity  thousandths ordered
 * @property int $received  thousandths delivered so far
 * @property int $rate  paise per unit
 * @property int $amount  paise
 * @property string|null $note
 * @property int $position
 */
class PurchaseOrderItem extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'purchase_order_id' => 'integer',
            'material_id' => 'integer',
            'quantity' => 'integer',
            'received' => 'integer',
            'rate' => 'integer',
            'amount' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    /** Thousandths still to come, never below zero. */
    public function pending(): int
    {
        return max(0, $this->quantity - $this->received);
    }
}
