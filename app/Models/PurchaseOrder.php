<?php

namespace App\Models;

use App\Enums\PurchaseOrderStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An order placed with a vendor for a project.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property string $reference
 * @property int|null $vendor_id
 * @property PurchaseOrderStatus $status
 * @property CarbonInterface $ordered_on
 * @property CarbonInterface|null $expected_on
 * @property int $items_total  paise
 * @property int $tax  paise
 * @property int $other_charges  paise
 * @property int $total  paise
 * @property string|null $delivery_to
 * @property string|null $terms
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 * @property-read Collection<int, PurchaseOrderItem> $items
 */
class PurchaseOrder extends Model
{
    use BelongsToCompany;
    use BelongsToProject;
    use SoftDeletes;

    protected $guarded = ['id', 'company_id', 'reference'];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'vendor_id' => 'integer',
            'status' => PurchaseOrderStatus::class,
            'ordered_on' => 'date',
            'expected_on' => 'date',
            'items_total' => 'integer',
            'tax' => 'integer',
            'other_charges' => 'integer',
            'total' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return BelongsTo<ConstructionParty, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(ConstructionParty::class, 'vendor_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** An order still waiting on its vendor, past the date it was expected. */
    public function isOverdue(string $today): bool
    {
        return $this->status->isOpen()
            && $this->expected_on !== null
            && $this->expected_on->toDateString() < $today;
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn($query->getModel()->qualifyColumn('status'), [
            PurchaseOrderStatus::Sent,
            PurchaseOrderStatus::PartReceived,
        ]);
    }

    /**
     * Search by reference, vendor name or note, and narrow by status.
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
                    ->orWhere('delivery_to', 'like', $like)
                    ->orWhereHas('vendor', fn (Builder $v) => $v->where('name', 'like', $like));
            });
        }

        $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $q->where($q->getModel()->qualifyColumn('status'), $v))
            ->when($filters['vendor_id'] ?? null, fn (Builder $q, string $v) => $q->where('vendor_id', (int) $v))
            ->when($filters['from'] ?? null, fn (Builder $q, string $v) => $q->whereDate('ordered_on', '>=', $v))
            ->when($filters['to'] ?? null, fn (Builder $q, string $v) => $q->whereDate('ordered_on', '<=', $v));
    }
}
