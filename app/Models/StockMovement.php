<?php

namespace App\Models;

use App\Enums\StockMovementKind;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One movement of stock on a site. Stock in hand is these added up, so nothing
 * is stored twice and the history always explains the balance.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int $material_id
 * @property StockMovementKind $kind
 * @property int $quantity  thousandths, signed: in is positive, out is negative
 * @property int $rate  paise per unit
 * @property int $amount  paise, signed like the quantity
 * @property CarbonInterface $happened_on
 * @property int|null $purchase_order_id
 * @property int|null $milestone_id
 * @property int|null $party_id
 * @property string|null $issued_to
 * @property string|null $challan
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class StockMovement extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'material_id' => 'integer',
            'kind' => StockMovementKind::class,
            'quantity' => 'integer',
            'rate' => 'integer',
            'amount' => 'integer',
            'happened_on' => 'date',
            'purchase_order_id' => 'integer',
            'milestone_id' => 'integer',
            'party_id' => 'integer',
            'created_by' => 'integer',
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
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    /**
     * @return BelongsTo<ConstructionMilestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ConstructionMilestone::class, 'milestone_id');
    }

    /**
     * @return BelongsTo<ConstructionParty, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(ConstructionParty::class, 'party_id');
    }

    /**
     * Search by challan, note or who took it, and narrow by kind and material.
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
                $q->where('challan', 'like', $like)
                    ->orWhere('issued_to', 'like', $like)
                    ->orWhereHas('material', fn (Builder $m) => $m->where('name', 'like', $like));
            });
        }

        $query
            ->when($filters['kind'] ?? null, fn (Builder $q, string $v) => $q->where($q->getModel()->qualifyColumn('kind'), $v))
            ->when($filters['material_id'] ?? null, fn (Builder $q, string $v) => $q->where($q->getModel()->qualifyColumn('material_id'), (int) $v))
            ->when($filters['from'] ?? null, fn (Builder $q, string $v) => $q->whereDate('happened_on', '>=', $v))
            ->when($filters['to'] ?? null, fn (Builder $q, string $v) => $q->whereDate('happened_on', '<=', $v));
    }
}
